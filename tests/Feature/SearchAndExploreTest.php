<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Follow;
use App\Models\Hashtag;
use App\Models\Post;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchAndExploreTest extends TestCase
{
    use RefreshDatabase;

    public function test_explore_shows_public_posts_and_trending_hashtags_excluding_private_and_blocked(): void
    {
        $viewer = User::factory()->create();
        Profile::factory()->create(['user_id' => $viewer->id]);

        $publicUser = User::factory()->create(['username' => 'public_creator']);
        Profile::factory()->create(['user_id' => $publicUser->id, 'is_private' => false]);
        $publicPost = Post::factory()->create(['user_id' => $publicUser->id, 'caption' => 'Public Explore Shot']);

        $privateUser = User::factory()->create(['username' => 'secret_creator']);
        Profile::factory()->privateAccount()->create(['user_id' => $privateUser->id]);
        Post::factory()->create(['user_id' => $privateUser->id, 'caption' => 'Secret Private Shot']);

        $blockedUser = User::factory()->create(['username' => 'blocked_creator']);
        Profile::factory()->create(['user_id' => $blockedUser->id, 'is_private' => false]);
        Post::factory()->create(['user_id' => $blockedUser->id, 'caption' => 'Blocked User Shot']);
        Block::create(['blocker_id' => $viewer->id, 'blocked_id' => $blockedUser->id]);

        $tag = Hashtag::factory()->create(['name' => 'sunset', 'posts_count' => 1]);
        $publicPost->hashtags()->attach($tag->id);

        $this->actingAs($viewer)
            ->get(route('explore.index'))
            ->assertStatus(200)
            ->assertSee('@public_creator')
            ->assertSee('Public Explore Shot')
            ->assertSee('#sunset')
            ->assertDontSee('Secret Private Shot')
            ->assertDontSee('Blocked User Shot')
            ->assertDontSee('@blocked_creator');
    }

    public function test_hashtag_page_filters_posts_and_respects_privacy(): void
    {
        $viewer = User::factory()->create();
        Profile::factory()->create(['user_id' => $viewer->id]);

        $publicUser = User::factory()->create(['username' => 'pub_tagger']);
        Profile::factory()->create(['user_id' => $publicUser->id]);

        $followedPrivate = User::factory()->create(['username' => 'followed_priv']);
        Profile::factory()->privateAccount()->create(['user_id' => $followedPrivate->id]);
        Follow::create(['follower_id' => $viewer->id, 'following_id' => $followedPrivate->id]);

        $unfollowedPrivate = User::factory()->create(['username' => 'hidden_priv']);
        Profile::factory()->privateAccount()->create(['user_id' => $unfollowedPrivate->id]);

        $hashtag = Hashtag::factory()->create(['name' => 'travel', 'posts_count' => 3]);

        $p1 = Post::factory()->create(['user_id' => $publicUser->id]);
        $p2 = Post::factory()->create(['user_id' => $followedPrivate->id]);
        $p3 = Post::factory()->create(['user_id' => $unfollowedPrivate->id]);
        $hashtag->posts()->attach([$p1->id, $p2->id, $p3->id]);

        $this->actingAs($viewer)
            ->get(route('explore.hashtag', 'travel'))
            ->assertStatus(200)
            ->assertSee('@pub_tagger')
            ->assertSee('@followed_priv')
            ->assertDontSee('@hidden_priv');
    }

    public function test_search_finds_users_hashtags_posts_and_escapes_wildcards(): void
    {
        $viewer = User::factory()->create(['username' => 'viewer_user']);
        Profile::factory()->create(['user_id' => $viewer->id]);

        $match = User::factory()->create(['name' => 'Elena Vance', 'username' => 'elena_photo']);
        Profile::factory()->create(['user_id' => $match->id]);

        $blocked = User::factory()->create(['name' => 'Elena Blocked', 'username' => 'elena_blocked']);
        Profile::factory()->create(['user_id' => $blocked->id]);
        Block::create(['blocker_id' => $viewer->id, 'blocked_id' => $blocked->id]);

        $tag = Hashtag::factory()->create(['name' => 'elena_art', 'posts_count' => 1]);
        $post = Post::factory()->create(['user_id' => $match->id, 'caption' => 'Artwork #elena_art']);
        $post->hashtags()->attach($tag->id);

        // Search by @username
        $this->actingAs($viewer)
            ->get(route('search.index', ['q' => '@elena']))
            ->assertStatus(200)
            ->assertSee('@elena_photo')
            ->assertDontSee('@elena_blocked');

        // JSON live search for #hashtag
        $this->actingAs($viewer)
            ->getJson(route('search.index', ['q' => '#elena']))
            ->assertStatus(200)
            ->assertJsonFragment(['name' => 'elena_art']);

        // Wildcard '%' must be escaped and not match everyone
        $this->actingAs($viewer)
            ->getJson(route('search.index', ['q' => '%']))
            ->assertStatus(200)
            ->assertJson(['users' => [], 'hashtags' => []]);
    }
}
