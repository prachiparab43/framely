<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Comment;
use App\Models\Conversation;
use App\Models\Follow;
use App\Models\Notification;
use App\Models\Post;
use App\Models\PostMedia;
use App\Models\Profile;
use App\Models\SavedPost;
use App\Models\Story;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_including_strict_csp_are_present(): void
    {
        $response = $this->get(route('landing'));

        $response->assertStatus(200)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringNotContainsString("'unsafe-eval'", $csp);
    }

    public function test_guests_cannot_access_protected_routes(): void
    {
        $routes = [
            route('home'),
            route('profile.edit'),
            route('posts.create'),
            route('explore.index'),
            route('search.index'),
            route('notifications.index'),
            route('messages.index'),
            route('settings.index'),
            route('settings.export'),
            route('saved.index'),
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_xss_payloads_are_escaped_in_profiles_posts_comments_and_messages(): void
    {
        $xssPayload = '<script>alert("xss")</script>';

        $alice = User::factory()->create(['username' => 'alice_xss']);
        Profile::factory()->create(['user_id' => $alice->id, 'bio' => $xssPayload]);

        $bob = User::factory()->create(['username' => 'bob_xss']);
        Profile::factory()->create(['user_id' => $bob->id]);

        $post = Post::factory()->create(['user_id' => $alice->id, 'caption' => $xssPayload]);
        Comment::factory()->create(['post_id' => $post->id, 'user_id' => $bob->id, 'body' => $xssPayload]);

        $conv = Conversation::factory()->create(['direct_key' => Conversation::directKeyFor($alice->id, $bob->id)]);
        $conv->participants()->attach([$alice->id, $bob->id]);
        $conv->messages()->create(['sender_id' => $bob->id, 'body' => $xssPayload]);

        $this->actingAs($alice)
            ->get(route('profile.show', $alice))
            ->assertStatus(200)
            ->assertDontSee($xssPayload, false)
            ->assertSee(e($xssPayload), false);

        $this->actingAs($alice)
            ->get(route('posts.show', $post))
            ->assertStatus(200)
            ->assertDontSee($xssPayload, false)
            ->assertSee(e($xssPayload), false);

        $this->actingAs($alice)
            ->get(route('messages.show', $conv))
            ->assertStatus(200)
            ->assertDontSee($xssPayload, false)
            ->assertSee(e($xssPayload), false);
    }

    public function test_private_data_export_streams_json_and_never_touches_public_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = User::factory()->create(['username' => 'export_user', 'email' => 'export@example.test']);
        Profile::factory()->create(['user_id' => $user->id, 'bio' => 'Exportable bio']);
        Post::factory()->create(['user_id' => $user->id, 'caption' => 'Exportable post']);

        $response = $this->actingAs($user)->get(route('settings.export'));
        $response->assertStatus(200);
        $this->assertStringContainsString('attachment;', (string) $response->headers->get('content-disposition'));

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_idor_authorization_across_models_and_rate_limiting(): void
    {
        $owner = User::factory()->create();
        Profile::factory()->create(['user_id' => $owner->id]);
        $post = Post::factory()->create(['user_id' => $owner->id]);
        $comment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => $owner->id]);
        $notification = Notification::factory()->create(['user_id' => $owner->id, 'actor_id' => $owner->id]);

        $attacker = User::factory()->create();
        Profile::factory()->create(['user_id' => $attacker->id]);

        $this->actingAs($attacker)->put(route('posts.update', $post), ['caption' => 'hijack'])->assertStatus(403);
        $this->actingAs($attacker)->delete(route('posts.destroy', $post))->assertStatus(403);
        $this->actingAs($attacker)->delete(route('comments.destroy', $comment))->assertStatus(403);
        $this->actingAs($attacker)->post(route('notifications.read', $notification))->assertStatus(403);

        // Verify throttle:5,1 on settings.export returns 429 on 6th call
        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($attacker)->get(route('settings.export'))->assertStatus(200);
        }
        $this->actingAs($attacker)->get(route('settings.export'))->assertStatus(429);
    }

    public function test_private_post_and_story_media_are_stored_privately_and_strictly_authorized(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $privateOwner = User::factory()->create(['username' => 'priv_media_owner']);
        Profile::factory()->privateAccount()->create(['user_id' => $privateOwner->id]);

        $follower = User::factory()->create(['username' => 'approved_follower']);
        Profile::factory()->create(['user_id' => $follower->id]);
        Follow::create(['follower_id' => $follower->id, 'following_id' => $privateOwner->id]);

        $stranger = User::factory()->create(['username' => 'media_stranger']);
        Profile::factory()->create(['user_id' => $stranger->id]);

        $blockedFollower = User::factory()->create(['username' => 'blocked_follower']);
        Profile::factory()->create(['user_id' => $blockedFollower->id]);
        Block::create(['blocker_id' => $privateOwner->id, 'blocked_id' => $blockedFollower->id]);

        // Upload avatar (public), post image (private local), and active story (private local)
        $this->actingAs($privateOwner)->put(route('profile.update'), [
            'name' => $privateOwner->name,
            'username' => $privateOwner->username,
            'is_private' => '1',
            'avatar' => UploadedFile::fake()->image('avatar.jpg', 300, 300),
        ])->assertRedirect();

        $this->actingAs($privateOwner)->post(route('posts.store'), [
            'media' => [UploadedFile::fake()->image('secret.jpg', 800, 800)],
            'caption' => 'Private photo',
        ])->assertRedirect();

        $this->actingAs($privateOwner)->post(route('stories.store'), [
            'media' => UploadedFile::fake()->image('secret-story.jpg', 720, 1280),
            'caption' => 'Private story',
        ])->assertRedirect();

        $privateOwner->refresh();
        $media = PostMedia::firstOrFail();
        $story = Story::firstOrFail();

        // Avatar remains on public disk; post & story media never touch public disk
        Storage::disk('public')->assertExists($privateOwner->profile->avatar_path);
        Storage::disk('public')->assertMissing($media->file_path);
        Storage::disk('public')->assertMissing($story->media_path);
        Storage::disk('local')->assertExists($media->file_path);
        Storage::disk('local')->assertExists($story->media_path);

        $postUrl = route('media.post', $media);
        $thumbUrl = route('media.post', ['postMedia' => $media, 'variant' => 'thumb']);
        $storyUrl = route('media.story', $story);

        // Guests cannot access private media
        Auth::guard('web')->logout();
        $this->get($postUrl)->assertRedirect(route('login'));
        $this->get($storyUrl)->assertRedirect(route('login'));

        // Unrelated stranger and blocked user are denied
        $this->actingAs($stranger)->get($postUrl)->assertStatus(403);
        $this->actingAs($stranger)->get($thumbUrl)->assertStatus(403);
        $this->actingAs($stranger)->get($storyUrl)->assertStatus(403);
        $this->actingAs($blockedFollower)->get($postUrl)->assertStatus(403);
        $this->actingAs($blockedFollower)->get($storyUrl)->assertStatus(403);

        // Owner and approved follower can access active media with nosniff + private cache
        foreach ([$privateOwner, $follower] as $authorizedViewer) {
            $this->actingAs($authorizedViewer)->get($postUrl)
                ->assertStatus(200)
                ->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->actingAs($authorizedViewer)->get($thumbUrl)->assertStatus(200);
            $this->actingAs($authorizedViewer)->get($storyUrl)
                ->assertStatus(200)
                ->assertHeader('X-Content-Type-Options', 'nosniff');
        }

        // Expired story denies even owner and follower immediately
        $story->update(['expires_at' => now()->subMinute()]);
        $this->actingAs($privateOwner)->get($storyUrl)->assertStatus(403);
        $this->actingAs($follower)->get($storyUrl)->assertStatus(403);

        // Production X-Accel-Redirect headers work when enabled
        config(['filesystems.x_accel_redirect' => true]);
        $this->actingAs($follower)->get($postUrl)
            ->assertStatus(200)
            ->assertHeader('X-Accel-Redirect', '/internal-private-media/'.$media->file_path)
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_saved_posts_excludes_blocked_and_unfollowed_private_authors(): void
    {
        $viewer = User::factory()->create();
        Profile::factory()->create(['user_id' => $viewer->id]);

        $authorPrivateLater = User::factory()->create(['username' => 'went_private']);
        $privateProfile = Profile::factory()->create(['user_id' => $authorPrivateLater->id, 'is_private' => false]);
        $privateLaterPost = Post::factory()->create(['user_id' => $authorPrivateLater->id]);

        $authorBlockedLater = User::factory()->create(['username' => 'blocked_later']);
        Profile::factory()->create(['user_id' => $authorBlockedLater->id, 'is_private' => false]);
        $blockedLaterPost = Post::factory()->create(['user_id' => $authorBlockedLater->id]);

        $publicAuthor = User::factory()->create(['username' => 'still_public']);
        Profile::factory()->create(['user_id' => $publicAuthor->id, 'is_private' => false]);
        $publicPost = Post::factory()->create(['user_id' => $publicAuthor->id]);

        SavedPost::create(['user_id' => $viewer->id, 'post_id' => $privateLaterPost->id]);
        SavedPost::create(['user_id' => $viewer->id, 'post_id' => $blockedLaterPost->id]);
        SavedPost::create(['user_id' => $viewer->id, 'post_id' => $publicPost->id]);

        // Initially all 3 appear in Saved Posts
        $this->actingAs($viewer)->get(route('saved.index'))
            ->assertStatus(200)
            ->assertSee(route('posts.show', $privateLaterPost))
            ->assertSee(route('posts.show', $blockedLaterPost))
            ->assertSee(route('posts.show', $publicPost));

        // Author 1 goes private (viewer does not follow) and Author 2 blocks viewer
        $privateProfile->update(['is_private' => true]);
        Block::create(['blocker_id' => $authorBlockedLater->id, 'blocked_id' => $viewer->id]);

        $this->actingAs($viewer)->get(route('saved.index'))
            ->assertStatus(200)
            ->assertDontSee(route('posts.show', $privateLaterPost))
            ->assertDontSee(route('posts.show', $blockedLaterPost))
            ->assertSee(route('posts.show', $publicPost));
    }

    public function test_production_nginx_config_preserves_security_headers_and_internal_media_isolation(): void
    {
        $conf = file_get_contents(base_path('deployment/nginx/framely-production.conf'));
        $this->assertIsString($conf);

        $this->assertStringContainsString('location ^~ /build/', $conf);
        $this->assertStringContainsString('location ^~ /storage/', $conf);
        $this->assertStringContainsString('location ^~ /internal-private-media/', $conf);
        $this->assertStringContainsString('internal;', $conf);

        // Each static location that sets add_header must repeat nosniff and HSTS
        $this->assertSame(4, substr_count($conf, 'add_header X-Content-Type-Options "nosniff" always;'));
        $this->assertSame(4, substr_count($conf, 'add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;'));
    }
}
