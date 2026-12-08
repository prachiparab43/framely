<?php

namespace Tests\Feature;

use App\Jobs\GeneratePostThumbnailsJob;
use App\Jobs\PruneExpiredStoriesJob;
use App\Models\Follow;
use App\Models\Hashtag;
use App\Models\Notification;
use App\Models\Post;
use App\Models\PostMedia;
use App\Models\Profile;
use App\Models\Story;
use App\Models\User;
use App\Services\ExploreService;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_feed_has_bounded_query_count_without_n_plus_one(): void
    {
        $viewer = User::factory()->create();
        Profile::factory()->create(['user_id' => $viewer->id]);

        $author = User::factory()->create();
        Profile::factory()->create(['user_id' => $author->id]);
        Follow::create(['follower_id' => $viewer->id, 'following_id' => $author->id]);

        $tag = Hashtag::factory()->create(['name' => 'perf', 'posts_count' => 10]);

        for ($i = 0; $i < 10; $i++) {
            $post = Post::factory()->create(['user_id' => $author->id]);
            PostMedia::factory()->create(['post_id' => $post->id]);
            $post->hashtags()->attach($tag->id);
        }

        $this->actingAs($viewer);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get(route('home'))->assertStatus(200);

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // With 10 posts + media + hashtags + author profiles + stories + suggestions,
        // query count must stay flat (no N+1 per post).
        $this->assertLessThanOrEqual(20, $queryCount, "Expected <= 20 queries, got {$queryCount}");
    }

    public function test_trending_hashtags_and_unread_notifications_use_cache_and_invalidate(): void
    {
        $user = User::factory()->create();
        Profile::factory()->create(['user_id' => $user->id]);
        $actor = User::factory()->create();
        Profile::factory()->create(['user_id' => $actor->id]);

        Hashtag::factory()->create(['name' => 'cachedtag', 'posts_count' => 5]);

        $exploreService = app(ExploreService::class);
        $exploreService->trendingHashtags(10); // primes cache

        DB::flushQueryLog();
        DB::enableQueryLog();
        $cachedTags = $exploreService->trendingHashtags(10);
        $queriesOnHit = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame(0, $queriesOnHit);
        $this->assertTrue($cachedTags->contains('name', 'cachedtag'));

        // Unread notification cache hit & invalidation
        $notificationService = app(NotificationService::class);
        $this->assertSame(0, $notificationService->unreadCountFor($user));

        Notification::factory()->create(['user_id' => $user->id, 'actor_id' => $actor->id]);
        // Direct model insert didn't invalidate; recording via service does:
        $notificationService->record($user, $actor, 'new_follower');
        $this->assertSame(2, $notificationService->unreadCountFor($user));

        $notificationService->markAllAsRead($user);
        $this->assertSame(0, $notificationService->unreadCountFor($user));
    }

    public function test_post_thumbnail_job_generates_480px_thumbnail_and_prune_stories_job_cleans_expired(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        Profile::factory()->create(['user_id' => $user->id]);

        // Creating a post dispatches GeneratePostThumbnailsJob (sync in testing)
        $this->actingAs($user)->post(route('posts.store'), [
            'media' => [UploadedFile::fake()->image('large.jpg', 1200, 900)],
            'caption' => 'Thumbnail test',
        ])->assertRedirect();

        $media = PostMedia::firstOrFail();
        $this->assertNotNull($media->thumbnail_path);
        Storage::disk('public')->assertExists($media->thumbnail_path);

        if (function_exists('getimagesizefromstring')) {
            $dims = getimagesizefromstring(Storage::disk('public')->get($media->thumbnail_path));
            $this->assertSame(480, $dims[0]);
            $this->assertSame(480, $dims[1]);
        }

        // PruneExpiredStoriesJob removes expired stories + files while preserving active ones
        Storage::disk('public')->put('stories/images/expired.jpg', 'old');
        Storage::disk('public')->put('stories/images/active.jpg', 'new');

        $expired = Story::factory()->expired()->create([
            'user_id' => $user->id,
            'media_path' => 'stories/images/expired.jpg',
        ]);
        $active = Story::factory()->create([
            'user_id' => $user->id,
            'media_path' => 'stories/images/active.jpg',
        ]);

        PruneExpiredStoriesJob::dispatchSync(app(\App\Services\MediaService::class));

        $this->assertDatabaseMissing('stories', ['id' => $expired->id]);
        $this->assertDatabaseHas('stories', ['id' => $active->id]);
        Storage::disk('public')->assertMissing('stories/images/expired.jpg');
        Storage::disk('public')->assertExists('stories/images/active.jpg');
    }
}
