<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Conversation;
use App\Models\Notification;
use App\Models\Post;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
