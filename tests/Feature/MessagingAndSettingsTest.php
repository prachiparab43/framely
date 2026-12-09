<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Follow;
use App\Models\Message;
use App\Models\Post;
use App\Models\PostMedia;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MessagingAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_to_one_conversation_messaging_read_status_and_policy(): void
    {
        $alice = User::factory()->create(['username' => 'alice_msg']);
        Profile::factory()->create(['user_id' => $alice->id]);

        $bob = User::factory()->create(['username' => 'bob_msg']);
        Profile::factory()->create(['user_id' => $bob->id]);

        $outsider = User::factory()->create(['username' => 'outsider_msg']);
        Profile::factory()->create(['user_id' => $outsider->id]);

        // Start conversation twice -> reuses single thread
        $this->actingAs($alice)->post(route('messages.start', $bob))->assertRedirect();
        $this->actingAs($bob)->post(route('messages.start', $alice))->assertRedirect();

        $this->assertSame(1, Conversation::count());
        $conversation = Conversation::firstOrFail();

        // Alice sends a message via AJAX
        $sendRes = $this->actingAs($alice)
            ->postJson(route('messages.store', $conversation), ['body' => 'Hello Bob!'])
            ->assertStatus(201)
            ->assertJsonPath('message.body', 'Hello Bob!')
            ->assertJsonPath('message.is_read', false);

        $msgId = $sendRes->json('message.id');

        // Outsider cannot view, poll, or send
        $this->actingAs($outsider)->get(route('messages.show', $conversation))->assertStatus(403);
        $this->actingAs($outsider)->getJson(route('messages.poll', $conversation))->assertStatus(403);
        $this->actingAs($outsider)->postJson(route('messages.store', $conversation), ['body' => 'Spy'])->assertStatus(403);

        // Bob opens conversation -> marks Alice's message as read
        $this->actingAs($bob)
            ->get(route('messages.show', $conversation))
            ->assertStatus(200)
            ->assertSee('Hello Bob!');

        $this->assertNotNull(Message::findOrFail($msgId)->read_at);

        // Alice polls -> sees last_sent_read = true
        $this->actingAs($alice)
            ->getJson(route('messages.poll', [$conversation, 'after_id' => $msgId]))
            ->assertStatus(200)
            ->assertJson(['last_sent_read' => true]);
    }

    public function test_settings_password_change_and_privacy_toggle(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPass123'),
        ]);
        Profile::factory()->create(['user_id' => $user->id, 'is_private' => false]);

        $this->actingAs($user)->get(route('settings.index'))->assertStatus(200);

        // Wrong current password fails
        $this->actingAs($user)
            ->put(route('settings.password'), [
                'current_password' => 'WrongPass123',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])
            ->assertSessionHasErrors('current_password');

        // Valid current password updates hash
        $this->actingAs($user)
            ->put(route('settings.password'), [
                'current_password' => 'OldPass123',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('NewPass123', $user->fresh()->password));

        // Privacy toggle
        $this->actingAs($user)
            ->put(route('settings.privacy'), ['is_private' => '1'])
            ->assertSessionHas('status');

        $this->assertTrue($user->fresh()->profile->is_private);
    }

    public function test_blocking_unblocking_and_reporting_users_and_posts(): void
    {
        $alice = User::factory()->create(['username' => 'alice_safe']);
        Profile::factory()->create(['user_id' => $alice->id, 'following_count' => 1]);

        $bob = User::factory()->create(['username' => 'bob_bad']);
        Profile::factory()->create(['user_id' => $bob->id, 'followers_count' => 1]);
        Follow::create(['follower_id' => $alice->id, 'following_id' => $bob->id]);

        $post = Post::factory()->create(['user_id' => $bob->id]);

        // Report post
        $this->actingAs($alice)
            ->post(route('reports.store'), [
                'reportable_type' => 'post',
                'reportable_id' => $post->id,
                'reason' => 'spam',
                'details' => 'Spam link',
            ])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('reports', [
            'reporter_id' => $alice->id,
            'reportable_type' => Post::class,
            'reportable_id' => $post->id,
            'reason' => 'spam',
        ]);

        // Block Bob -> removes follow, decrements counts, blocks messaging
        $this->actingAs($alice)
            ->post(route('blocks.store', $bob))
            ->assertRedirect(route('settings.index'));

        $this->assertFalse($alice->fresh()->isFollowing($bob));
        $this->assertSame(0, $alice->fresh()->profile->following_count);
        $this->assertSame(0, $bob->fresh()->profile->followers_count);
        $this->actingAs($alice)->post(route('messages.start', $bob))->assertStatus(403);

        // Unblock Bob
        $this->actingAs($alice)
            ->delete(route('blocks.destroy', $bob))
            ->assertRedirect();

        $this->assertDatabaseMissing('blocks', ['blocker_id' => $alice->id, 'blocked_id' => $bob->id]);
    }

    public function test_delete_account_requires_password_and_removes_user_and_media(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->create(['password' => Hash::make('DeleteMe123')]);
        Storage::disk('public')->put('avatars/test-del.jpg', 'img');
        Profile::factory()->create(['user_id' => $user->id, 'avatar_path' => 'avatars/test-del.jpg']);

        $post = Post::factory()->create(['user_id' => $user->id]);
        Storage::disk('local')->put('posts/images/test-post-del.jpg', 'img');
        PostMedia::factory()->create(['post_id' => $post->id, 'file_path' => 'posts/images/test-post-del.jpg']);

        // Wrong password rejected
        $this->actingAs($user)
            ->delete(route('settings.account.destroy'), ['password' => 'Wrong123'])
            ->assertSessionHasErrors('password');
        $this->assertDatabaseHas('users', ['id' => $user->id]);

        // Correct password deletes account, logs out, cleans up files
        $this->actingAs($user)
            ->delete(route('settings.account.destroy'), ['password' => 'DeleteMe123'])
            ->assertRedirect(route('landing'));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
        Storage::disk('public')->assertMissing('avatars/test-del.jpg');
        Storage::disk('local')->assertMissing('posts/images/test-post-del.jpg');
    }
}
