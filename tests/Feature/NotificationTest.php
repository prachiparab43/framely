<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Notification;
use App\Models\Post;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_inbox_shows_events_and_hides_blocked_actors(): void
    {
        $recipient = User::factory()->create();
        Profile::factory()->create(['user_id' => $recipient->id]);

        $actor = User::factory()->create(['username' => 'friendly_actor']);
        Profile::factory()->create(['user_id' => $actor->id]);

        $blockedActor = User::factory()->create(['username' => 'blocked_actor']);
        Profile::factory()->create(['user_id' => $blockedActor->id]);
        Block::create(['blocker_id' => $recipient->id, 'blocked_id' => $blockedActor->id]);

        $post = Post::factory()->create(['user_id' => $recipient->id]);

        Notification::factory()->create([
            'user_id' => $recipient->id,
            'actor_id' => $actor->id,
            'type' => 'post_like',
            'notifiable_type' => Post::class,
            'notifiable_id' => $post->id,
        ]);

        Notification::factory()->create([
            'user_id' => $recipient->id,
            'actor_id' => $blockedActor->id,
            'type' => 'new_follower',
        ]);

        $this->actingAs($recipient)
            ->get(route('notifications.index'))
            ->assertStatus(200)
            ->assertSee('@friendly_actor')
            ->assertSee('liked your post.')
            ->assertDontSee('@blocked_actor');
    }

    public function test_user_can_mark_single_and_all_notifications_as_read_with_policy_guard(): void
    {
        $recipient = User::factory()->create();
        Profile::factory()->create(['user_id' => $recipient->id]);

        $actor = User::factory()->create();
        Profile::factory()->create(['user_id' => $actor->id]);

        $otherUser = User::factory()->create();
        Profile::factory()->create(['user_id' => $otherUser->id]);

        $n1 = Notification::factory()->create([
            'user_id' => $recipient->id,
            'actor_id' => $actor->id,
            'type' => 'new_follower',
        ]);
        $n2 = Notification::factory()->create([
            'user_id' => $recipient->id,
            'actor_id' => $actor->id,
            'type' => 'post_comment',
            'data' => ['excerpt' => 'Nice photo!'],
        ]);

        // Another user cannot mark recipient's notification as read
        $this->actingAs($otherUser)
            ->postJson(route('notifications.read', $n1))
            ->assertStatus(403);

        // Recipient marks single notification as read
        $this->actingAs($recipient)
            ->postJson(route('notifications.read', $n1))
            ->assertStatus(200)
            ->assertJson(['read' => true, 'unread_count' => 1]);

        $this->assertNotNull($n1->fresh()->read_at);
        $this->assertNull($n2->fresh()->read_at);

        // Recipient marks all remaining notifications as read
        $this->actingAs($recipient)
            ->postJson(route('notifications.read-all'))
            ->assertStatus(200)
            ->assertJson(['unread_count' => 0]);

        $this->assertNotNull($n2->fresh()->read_at);
    }
}
