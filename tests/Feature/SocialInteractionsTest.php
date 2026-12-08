<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Comment;
use App\Models\FollowRequest;
use App\Models\Notification;
use App\Models\Post;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocialInteractionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_like_and_unlike_visible_post_via_json(): void
    {
        $author = User::factory()->create();
        Profile::factory()->create(['user_id' => $author->id]);
        $post = Post::factory()->create(['user_id' => $author->id]);

        $viewer = User::factory()->create();
        Profile::factory()->create(['user_id' => $viewer->id]);

        // Like
        $this->actingAs($viewer)
            ->postJson(route('posts.like', $post))
            ->assertStatus(200)
            ->assertJson(['liked' => true, 'likes_count' => 1]);

        $this->assertDatabaseHas('likes', ['user_id' => $viewer->id, 'post_id' => $post->id]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $author->id,
            'actor_id' => $viewer->id,
            'type' => 'post_like',
        ]);

        // Unlike
        $this->actingAs($viewer)
            ->postJson(route('posts.like', $post))
            ->assertStatus(200)
            ->assertJson(['liked' => false, 'likes_count' => 0]);

        $this->assertDatabaseMissing('likes', ['user_id' => $viewer->id, 'post_id' => $post->id]);

        // Private author post cannot be liked by non-follower
        $author->profile->update(['is_private' => true]);
        $this->actingAs($viewer)->postJson(route('posts.like', $post))->assertStatus(403);
    }

    public function test_user_can_save_and_unsave_post_and_view_saved_list(): void
    {
        $author = User::factory()->create();
        Profile::factory()->create(['user_id' => $author->id]);
        $post = Post::factory()->create(['user_id' => $author->id, 'caption' => 'Bookmarkable Post']);

        $viewer = User::factory()->create();
        Profile::factory()->create(['user_id' => $viewer->id]);

        $this->actingAs($viewer)
            ->postJson(route('posts.save', $post))
            ->assertStatus(200)
            ->assertJson(['saved' => true]);

        $this->actingAs($viewer)
            ->get(route('saved.index'))
            ->assertStatus(200)
            ->assertSee('Bookmarkable Post');

        $this->actingAs($viewer)
            ->postJson(route('posts.save', $post))
            ->assertStatus(200)
            ->assertJson(['saved' => false]);

        $this->assertDatabaseMissing('saved_posts', ['user_id' => $viewer->id, 'post_id' => $post->id]);
    }

    public function test_user_can_comment_reply_and_delete_comments_with_policy_checks(): void
    {
        $author = User::factory()->create();
        Profile::factory()->create(['user_id' => $author->id]);
        $post = Post::factory()->create(['user_id' => $author->id]);

        $commenter = User::factory()->create();
        Profile::factory()->create(['user_id' => $commenter->id]);

        $bystander = User::factory()->create();
        Profile::factory()->create(['user_id' => $bystander->id]);

        // Create top-level comment
        $res1 = $this->actingAs($commenter)
            ->postJson(route('comments.store', $post), ['body' => 'Nice frame!'])
            ->assertStatus(201)
            ->assertJsonPath('comments_count', 1);

        $parentId = $res1->json('comment_id');

        // Reply to comment
        $this->actingAs($author)
            ->postJson(route('comments.store', $post), [
                'body' => 'Thank you!',
                'parent_id' => $parentId,
            ])
            ->assertStatus(201)
            ->assertJsonPath('comments_count', 2)
            ->assertJsonPath('parent_id', $parentId);

        // Bystander cannot delete commenter's comment
        $parentComment = Comment::findOrFail($parentId);
        $this->actingAs($bystander)->deleteJson(route('comments.destroy', $parentComment))->assertStatus(403);

        // Commenter deletes top-level comment (cascades reply, decrements count by 2)
        $this->actingAs($commenter)
            ->deleteJson(route('comments.destroy', $parentComment))
            ->assertStatus(200)
            ->assertJson(['deleted' => true, 'comments_count' => 0]);

        $this->assertSame(0, Comment::where('post_id', $post->id)->count());

        // Comments disabled post rejects new comments
        $post->update(['comments_disabled' => true]);
        $this->actingAs($commenter)
            ->postJson(route('comments.store', $post), ['body' => 'Blocked comment'])
            ->assertStatus(403);
    }

    public function test_public_follow_and_unfollow_updates_counts_and_blocks_self_or_blocked(): void
    {
        $alice = User::factory()->create();
        Profile::factory()->create(['user_id' => $alice->id]);

        $bob = User::factory()->create(['username' => 'bob_public']);
        Profile::factory()->create(['user_id' => $bob->id, 'is_private' => false]);

        // Self follow rejected
        $this->actingAs($alice)->postJson(route('follow.toggle', $alice))->assertStatus(422);

        // Follow Bob
        $this->actingAs($alice)
            ->postJson(route('follow.toggle', $bob))
            ->assertStatus(200)
            ->assertJson(['status' => 'following', 'followers_count' => 1]);

        $this->assertSame(1, $alice->fresh()->profile->following_count);
        $this->assertSame(1, $bob->fresh()->profile->followers_count);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $bob->id,
            'actor_id' => $alice->id,
            'type' => 'new_follower',
        ]);

        // Unfollow Bob
        $this->actingAs($alice)
            ->postJson(route('follow.toggle', $bob))
            ->assertStatus(200)
            ->assertJson(['status' => 'unfollowed', 'followers_count' => 0]);

        $this->assertSame(0, $alice->fresh()->profile->following_count);

        // Blocked user cannot follow
        Block::create(['blocker_id' => $bob->id, 'blocked_id' => $alice->id]);
        $this->actingAs($alice)->postJson(route('follow.toggle', $bob))->assertStatus(403);
    }

    public function test_private_follow_request_can_be_accepted_or_declined_by_target_only(): void
    {
        $requester = User::factory()->create();
        Profile::factory()->create(['user_id' => $requester->id]);

        $privateUser = User::factory()->create(['username' => 'maya_private']);
        Profile::factory()->privateAccount()->create(['user_id' => $privateUser->id]);

        $stranger = User::factory()->create();
        Profile::factory()->create(['user_id' => $stranger->id]);

        // Request follow
        $this->actingAs($requester)
            ->postJson(route('follow.toggle', $privateUser))
            ->assertStatus(200)
            ->assertJson(['status' => 'requested', 'followers_count' => 0]);

        $followRequest = FollowRequest::where('requester_id', $requester->id)
            ->where('target_id', $privateUser->id)
            ->firstOrFail();

        // Stranger cannot accept
        $this->actingAs($stranger)->postJson(route('follow-requests.accept', $followRequest))->assertStatus(403);

        // Target accepts
        $this->actingAs($privateUser)
            ->postJson(route('follow-requests.accept', $followRequest))
            ->assertStatus(200)
            ->assertJson(['status' => 'accepted']);

        $this->assertTrue($requester->fresh()->isFollowing($privateUser));
        $this->assertSame(1, $privateUser->fresh()->profile->followers_count);
        $this->assertSame(1, Notification::where('user_id', $requester->id)->where('type', 'follow_accepted')->count());
    }
}
