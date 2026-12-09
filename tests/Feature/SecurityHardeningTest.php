<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Comment;
use App\Models\Conversation;
use App\Models\Follow;
use App\Models\FollowRequest;
use App\Models\Notification;
use App\Models\Post;
use App\Models\PostMedia;
use App\Models\Profile;
use App\Models\Report;
use App\Models\SavedPost;
use App\Models\Story;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification as MailNotification;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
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
        $this->assertStringContainsString("base-uri 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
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

    public function test_corrupted_image_upload_fails_closed_without_raw_fallback(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->create();
        Profile::factory()->create(['user_id' => $user->id]);

        // Valid PNG signature + IHDR header (16x16) so getimagesize() passes, but missing IDAT so GD decoding fails
        $corruptedPngBytes = "\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR\x00\x00\x00\x10\x00\x00\x00\x10\x08\x02\x00\x00\x00\x90\x91\x68\x36";

        $corruptedAvatar = UploadedFile::fake()->createWithContent('broken-avatar.png', $corruptedPngBytes);
        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => $user->name,
                'username' => $user->username,
                'avatar' => $corruptedAvatar,
            ])
            ->assertSessionHasErrors('avatar');

        $corruptedPost = UploadedFile::fake()->createWithContent('broken-post.png', $corruptedPngBytes);
        $this->actingAs($user)
            ->post(route('posts.store'), [
                'media' => [$corruptedPost],
                'caption' => 'Should fail safely',
            ])
            ->assertSessionHasErrors('media.0');

        $this->assertNull($user->fresh()->profile->avatar_path);
        $this->assertSame(0, Post::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_reports_prevent_private_id_enumeration_and_duplicate_spam(): void
    {
        $reporter = User::factory()->create(['username' => 'rep_user']);
        Profile::factory()->create(['user_id' => $reporter->id]);

        $privateOwner = User::factory()->create(['username' => 'priv_rep_target']);
        Profile::factory()->privateAccount()->create(['user_id' => $privateOwner->id]);
        $privatePost = Post::factory()->create(['user_id' => $privateOwner->id]);

        $blockedOwner = User::factory()->create(['username' => 'blocked_rep_target']);
        Profile::factory()->create(['user_id' => $blockedOwner->id]);
        $blockedPost = Post::factory()->create(['user_id' => $blockedOwner->id]);
        $blockedComment = Comment::factory()->create(['post_id' => $blockedPost->id, 'user_id' => $blockedOwner->id]);
        Block::create(['blocker_id' => $blockedOwner->id, 'blocked_id' => $reporter->id]);

        $publicOwner = User::factory()->create(['username' => 'pub_rep_target']);
        Profile::factory()->create(['user_id' => $publicOwner->id]);
        $archivedPost = Post::factory()->create(['user_id' => $publicOwner->id, 'is_archived' => true]);
        $publicPost = Post::factory()->create(['user_id' => $publicOwner->id]);
        $ownPost = Post::factory()->create(['user_id' => $reporter->id]);

        // Nonexistent ID, private inaccessible post, archived post, blocked comment, and own post all yield identical generic rejection
        foreach ([
            ['reportable_type' => 'post', 'reportable_id' => 999999],
            ['reportable_type' => 'post', 'reportable_id' => $privatePost->id],
            ['reportable_type' => 'post', 'reportable_id' => $archivedPost->id],
            ['reportable_type' => 'comment', 'reportable_id' => $blockedComment->id],
            ['reportable_type' => 'post', 'reportable_id' => $ownPost->id],
            ['reportable_type' => 'user', 'reportable_id' => $blockedOwner->id],
            ['reportable_type' => 'user', 'reportable_id' => $reporter->id],
        ] as $payload) {
            $res = $this->actingAs($reporter)->post(route('reports.store'), [
                ...$payload,
                'reason' => 'spam',
            ]);
            $res->assertSessionHasErrors('reportable_id');
            $this->assertSame(
                'This item cannot be reported or is unavailable.',
                session('errors')->first('reportable_id')
            );
        }

        // Reporting a visible public post succeeds once
        $this->actingAs($reporter)->post(route('reports.store'), [
            'reportable_type' => 'post',
            'reportable_id' => $publicPost->id,
            'reason' => 'spam',
        ])->assertSessionHas('status');

        $this->assertSame(1, Report::count());

        // Duplicate pending report is rejected
        $this->actingAs($reporter)->post(route('reports.store'), [
            'reportable_type' => 'post',
            'reportable_id' => $publicPost->id,
            'reason' => 'harassment',
        ])->assertSessionHasErrors('reportable_id');

        $this->assertSame(1, Report::count());
    }

    public function test_password_change_rotates_remember_token_and_invalidates_other_sessions(): void
    {
        $user = User::factory()->create([
            'email' => 'rotate@example.test',
            'password' => Hash::make('OldSecret123'),
        ]);
        Profile::factory()->create(['user_id' => $user->id]);

        $this->post(route('login'), [
            'login' => $user->email,
            'password' => 'OldSecret123',
            'remember' => '1',
        ])->assertRedirect(route('home'));

        $oldRememberToken = $user->fresh()->remember_token;
        $this->assertNotNull($oldRememberToken);

        // Capture old session HMAC password hash before changing password
        $oldPasswordHashInSession = session('password_hash_web');
        $this->assertNotEmpty($oldPasswordHashInSession);

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->insert([
                'id' => 'stale-other-device-session',
                'user_id' => $user->id,
                'ip_address' => '198.51.100.10',
                'user_agent' => 'OtherDevice',
                'payload' => base64_encode(serialize([])),
                'last_activity' => time(),
            ]);
        }

        $this->put(route('settings.password'), [
            'current_password' => 'OldSecret123',
            'password' => 'NewSecret123',
            'password_confirmation' => 'NewSecret123',
        ])->assertSessionHas('status');

        $freshUser = $user->fresh();
        $this->assertTrue(Hash::check('NewSecret123', $freshUser->password));
        $this->assertNotSame($oldRememberToken, $freshUser->remember_token);

        // Current session remains authenticated on subsequent requests
        $this->get(route('settings.index'))->assertStatus(200);

        if (config('session.driver') === 'database') {
            $this->assertDatabaseMissing(config('session.table', 'sessions'), [
                'id' => 'stale-other-device-session',
            ]);
        }

        // Another device still holding old password_hash_web is logged out by AuthenticateSession
        $this->withSession(['password_hash_web' => $oldPasswordHashInSession])
            ->get(route('home'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_unfollowed_users_cannot_start_direct_messages_with_private_accounts(): void
    {
        $privateUser = User::factory()->create(['username' => 'private_dm_target']);
        Profile::factory()->privateAccount()->create(['user_id' => $privateUser->id]);

        $publicUser = User::factory()->create(['username' => 'public_dm_target']);
        Profile::factory()->create(['user_id' => $publicUser->id]);

        $sender = User::factory()->create(['username' => 'dm_sender']);
        Profile::factory()->create(['user_id' => $sender->id]);

        // Messages modal does not expose unfollowed private account, but includes public account
        $this->actingAs($sender)->get(route('messages.index'))
            ->assertStatus(200)
            ->assertDontSee('@'.$privateUser->username)
            ->assertSee('@'.$publicUser->username);

        // Direct attempt to start DM with unfollowed private account returns 403
        $this->actingAs($sender)
            ->post(route('messages.start', $privateUser))
            ->assertStatus(403);

        // Once sender follows private account, DM initiation succeeds
        Follow::create(['follower_id' => $sender->id, 'following_id' => $privateUser->id]);

        $this->actingAs($sender)->get(route('messages.index'))
            ->assertStatus(200)
            ->assertSee('@'.$privateUser->username);

        $this->actingAs($sender)
            ->post(route('messages.start', $privateUser))
            ->assertRedirect();
    }

    public function test_login_route_enforces_per_ip_spray_rate_limit(): void
    {
        $sprayIp = '203.0.113.50';

        for ($i = 0; $i < 30; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $sprayIp])
                ->post(route('login'), [
                    'login' => "spray_user_{$i}@example.test",
                    'password' => 'WrongPassword123',
                ])
                ->assertStatus(302)
                ->assertSessionHasErrors('login');
        }

        // 31st attempt from same IP across distinct accounts is throttled with 429
        $this->withServerVariables(['REMOTE_ADDR' => $sprayIp])
            ->post(route('login'), [
                'login' => 'spray_user_final@example.test',
                'password' => 'WrongPassword123',
            ])
            ->assertStatus(429);
    }

    public function test_forgot_password_returns_identical_non_enumerating_response(): void
    {
        MailNotification::fake();

        $user = User::factory()->create(['email' => 'known-user@example.test']);

        $knownRes = $this->post(route('password.email'), [
            'email' => $user->email,
        ]);
        $knownRes->assertRedirect()->assertSessionHas('status')->assertSessionHasNoErrors();
        $knownStatus = session('status');

        $unknownRes = $this->post(route('password.email'), [
            'email' => 'nonexistent-user@example.test',
        ]);
        $unknownRes->assertRedirect()->assertSessionHas('status')->assertSessionHasNoErrors();
        $unknownStatus = session('status');

        $this->assertSame($knownStatus, $unknownStatus);
        MailNotification::assertSentTo($user, ResetPassword::class);
    }

    public function test_phase_c_route_rate_limits_protect_messaging_stories_and_follow_requests(): void
    {
        $actor = User::factory()->create(['username' => 'throttle_actor']);
        Profile::factory()->create(['user_id' => $actor->id]);

        $peer = User::factory()->create(['username' => 'throttle_peer']);
        Profile::factory()->create(['user_id' => $peer->id]);

        // messages.start throttle:30,1
        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($actor)->post(route('messages.start', $peer))->assertRedirect();
        }
        $this->actingAs($actor)->post(route('messages.start', $peer))->assertStatus(429);

        // messages.poll throttle:60,1
        $conversation = Conversation::firstOrFail();
        for ($i = 0; $i < 60; $i++) {
            $this->actingAs($actor)->getJson(route('messages.poll', $conversation))->assertStatus(200);
        }
        $this->actingAs($actor)->getJson(route('messages.poll', $conversation))->assertStatus(429);

        // stories.view throttle:60,1
        $story = Story::factory()->create(['user_id' => $peer->id]);
        for ($i = 0; $i < 60; $i++) {
            $this->actingAs($actor)->postJson(route('stories.view', $story))->assertStatus(200);
        }
        $this->actingAs($actor)->postJson(route('stories.view', $story))->assertStatus(429);

        // follow-requests.accept throttle:30,1
        $followRequest = FollowRequest::create([
            'requester_id' => $actor->id,
            'target_id' => $peer->id,
            'status' => 'pending',
        ]);
        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($peer)->postJson(route('follow-requests.accept', $followRequest))->assertStatus(200);
        }
        $this->actingAs($peer)->postJson(route('follow-requests.accept', $followRequest))->assertStatus(429);
    }

    public function test_session_config_defaults_to_encrypted_and_secure_cookies_in_production(): void
    {
        // In testing/local env (without explicit overrides), defaults remain false for HTTP local dev/tests
        $testingConfig = require config_path('session.php');
        $this->assertFalse((bool) $testingConfig['encrypt']);
        $this->assertFalse((bool) $testingConfig['secure']);

        // Evaluate config/session.php in a clean isolated PHP process with APP_ENV=production
        // and no .env SESSION_* overrides (only Foundation\Application container bound for storage_path()).
        $basePath = var_export(base_path(), true);
        $sessionPath = var_export(config_path('session.php'), true);
        $autoloadPath = var_export(base_path('vendor/autoload.php'), true);
        $script = "require {$autoloadPath}; new Illuminate\\Foundation\\Application({$basePath}); \$c = require {$sessionPath}; echo json_encode(['encrypt' => \$c['encrypt'], 'secure' => \$c['secure']]);";

        $process = new Process(
            [PHP_BINARY, '-r', $script],
            base_path(),
            [
                'APP_ENV' => 'production',
                'SESSION_ENCRYPT' => false,
                'SESSION_SECURE_COOKIE' => false,
                'SYSTEMROOT' => getenv('SYSTEMROOT') ?: 'C:\\Windows',
            ]
        );
        $process->mustRun();

        $prodConfig = json_decode($process->getOutput(), true);
        $this->assertIsArray($prodConfig);
        $this->assertTrue($prodConfig['encrypt']);
        $this->assertTrue($prodConfig['secure']);
    }
}
