<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Comment;
use App\Models\Conversation;
use App\Models\Follow;
use App\Models\FollowRequest;
use App\Models\Hashtag;
use App\Models\Like;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Post;
use App\Models\PostMedia;
use App\Models\Profile;
use App\Models\Report;
use App\Models\SavedPost;
use App\Models\Story;
use App\Models\StoryView;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_nineteen_required_tables_exist(): void
    {
        $requiredTables = [
            'users',
            'profiles',
            'posts',
            'post_media',
            'comments',
            'likes',
            'follows',
            'follow_requests',
            'hashtags',
            'post_hashtags',
            'saved_posts',
            'stories',
            'story_views',
            'notifications',
            'conversations',
            'conversation_participants',
            'messages',
            'blocks',
            'reports',
        ];

        foreach ($requiredTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to exist.");
        }
    }

    public function test_user_profile_posts_media_and_cascade_deletes(): void
    {
        $user = User::factory()->create();
        $profile = Profile::factory()->create(['user_id' => $user->id]);
        $post = Post::factory()->create(['user_id' => $user->id]);
        $media1 = PostMedia::factory()->create(['post_id' => $post->id, 'sort_order' => 1]);
        $media0 = PostMedia::factory()->create(['post_id' => $post->id, 'sort_order' => 0]);

        $this->assertTrue($user->profile->is($profile));
        $this->assertTrue($profile->user->is($user));
        $this->assertCount(1, $user->posts);
        $this->assertSame([$media0->id, $media1->id], $post->media->pluck('id')->all());

        $user->delete();

        $this->assertDatabaseMissing('profiles', ['id' => $profile->id]);
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
        $this->assertDatabaseMissing('post_media', ['id' => $media0->id]);
    }

    public function test_duplicate_likes_and_duplicate_follows_are_prevented_by_database(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $bob->id]);

        Like::create(['user_id' => $alice->id, 'post_id' => $post->id]);
        Follow::create(['follower_id' => $alice->id, 'following_id' => $bob->id]);

        $this->assertTrue($alice->likedPosts->contains($post));
        $this->assertTrue($alice->following->contains($bob));
        $this->assertTrue($bob->followers->contains($alice));

        $likeExceptionThrown = false;
        try {
            Like::create(['user_id' => $alice->id, 'post_id' => $post->id]);
        } catch (QueryException) {
            $likeExceptionThrown = true;
        }
        $this->assertTrue($likeExceptionThrown, 'Duplicate like must violate unique constraint.');

        $followExceptionThrown = false;
        try {
            Follow::create(['follower_id' => $alice->id, 'following_id' => $bob->id]);
        } catch (QueryException) {
            $followExceptionThrown = true;
        }
        $this->assertTrue($followExceptionThrown, 'Duplicate follow must violate unique constraint.');
    }

    public function test_comments_replies_hashtags_and_saved_posts_relationships(): void
    {
        $author = User::factory()->create();
        $commenter = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $parent = Comment::factory()->create(['post_id' => $post->id, 'user_id' => $commenter->id]);
        $reply = Comment::factory()->create([
            'post_id' => $post->id,
            'user_id' => $author->id,
            'parent_id' => $parent->id,
        ]);

        $hashtag = Hashtag::factory()->create(['name' => 'laravel']);
        $post->hashtags()->attach($hashtag->id);
        SavedPost::create(['user_id' => $commenter->id, 'post_id' => $post->id]);

        $this->assertTrue($reply->parent->is($parent));
        $this->assertTrue($parent->replies->contains($reply));
        $this->assertTrue($post->hashtags->contains($hashtag));
        $this->assertTrue($hashtag->posts->contains($post));
        $this->assertTrue($commenter->savedPosts->contains($post));
    }

    public function test_stories_active_scope_views_and_follow_requests(): void
    {
        $creator = User::factory()->create();
        $viewer = User::factory()->create();

        $activeStory = Story::factory()->create(['user_id' => $creator->id]);
        $expiredStory = Story::factory()->expired()->create(['user_id' => $creator->id]);

        StoryView::create([
            'story_id' => $activeStory->id,
            'viewer_id' => $viewer->id,
            'viewed_at' => now(),
        ]);

        $followRequest = FollowRequest::factory()->create([
            'requester_id' => $viewer->id,
            'target_id' => $creator->id,
        ]);

        $activeIds = Story::active()->pluck('id')->all();
        $this->assertContains($activeStory->id, $activeIds);
        $this->assertNotContains($expiredStory->id, $activeIds);
        $this->assertTrue($activeStory->viewers->contains($viewer));
        $this->assertTrue($creator->receivedFollowRequests->contains($followRequest));
    }

    public function test_notifications_conversations_messages_blocks_and_reports(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $alice->id]);

        $notification = Notification::factory()->create([
            'user_id' => $alice->id,
            'actor_id' => $bob->id,
            'type' => 'post_like',
            'notifiable_type' => Post::class,
            'notifiable_id' => $post->id,
        ]);

        $conversation = Conversation::factory()->create([
            'direct_key' => Conversation::directKeyFor($alice->id, $bob->id),
        ]);
        $conversation->participants()->attach([$alice->id, $bob->id]);
        $message = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $bob->id,
        ]);

        Block::create(['blocker_id' => $alice->id, 'blocked_id' => $bob->id]);
        $report = Report::factory()->create([
            'reporter_id' => $alice->id,
            'reportable_type' => Post::class,
            'reportable_id' => $post->id,
        ]);

        $this->assertSame(1, $alice->socialNotifications()->unread()->count());
        $this->assertTrue($notification->notifiable->is($post));
        $this->assertTrue($conversation->latestMessage->is($message));
        $this->assertTrue($alice->blockedUsers->contains($bob));
        $this->assertTrue($bob->blockedByUsers->contains($alice));
        $this->assertTrue($report->reportable->is($post));
    }

    public function test_database_seeder_runs_cleanly(): void
    {
        $this->seed();

        $this->assertDatabaseHas('users', ['username' => 'alex_rivera']);
        $this->assertDatabaseHas('hashtags', ['name' => 'photography']);
        $this->assertGreaterThanOrEqual(2, Post::count());
        $this->assertGreaterThanOrEqual(1, Conversation::count());
    }
}
