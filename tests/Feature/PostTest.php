<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Follow;
use App\Models\Hashtag;
use App\Models\Post;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_user_can_create_multi_image_post_with_hashtags(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['username' => 'creator_one']);
        Profile::factory()->create(['user_id' => $user->id]);

        $img1 = UploadedFile::fake()->image('one.jpg', 1800, 1200);
        $img2 = UploadedFile::fake()->image('two.png', 900, 900);

        $response = $this->actingAs($user)->post(route('posts.store'), [
            'media' => [$img1, $img2],
            'caption' => 'Sunset walk #Photography #Nature #photography',
            'location' => 'Harbor',
        ]);

        $post = Post::first();
        $this->assertNotNull($post);
        $response->assertRedirect(route('posts.show', $post));

        $this->assertCount(2, $post->media);
        $this->assertSame([0, 1], $post->media->pluck('sort_order')->all());
        Storage::disk('public')->assertExists($post->media[0]->file_path);
        Storage::disk('public')->assertExists($post->media[1]->file_path);

        // First image downscaled to max 1440px
        $this->assertSame(1440, $post->media[0]->width);
        $this->assertSame(960, $post->media[0]->height);

        // Deduplicated lowercase hashtags & synced counts
        $this->assertSame(['nature', 'photography'], $post->hashtags->pluck('name')->sort()->values()->all());
        $this->assertSame(1, Hashtag::where('name', 'photography')->value('posts_count'));
        $this->assertSame(1, $user->fresh()->profile->posts_count);
    }

    public function test_user_can_upload_valid_mp4_video_and_spoofed_media_is_rejected(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        Profile::factory()->create(['user_id' => $user->id]);

        // Minimal valid ISO Base Media / MP4 ftyp box header recognized by finfo as video/mp4
        $mp4Header = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom";
        $video = UploadedFile::fake()->createWithContent('clip.mp4', $mp4Header);

        $this->actingAs($user)
            ->post(route('posts.store'), [
                'media' => [$video],
                'caption' => 'Video clip #motion',
            ])
            ->assertRedirect();

        $post = Post::first();
        $this->assertSame('video', $post->media->first()->media_type);
        Storage::disk('public')->assertExists($post->media->first()->file_path);

        // Spoofed PHP disguised as jpg must be rejected
        $spoofed = UploadedFile::fake()->createWithContent('evil.jpg', '<?php system("id"); ?>');
        $this->actingAs($user)
            ->post(route('posts.store'), [
                'media' => [$spoofed],
                'caption' => 'Should fail',
            ])
            ->assertSessionHasErrors('media.0');
    }

    public function test_owner_can_edit_and_delete_post_and_cleanup_files_and_counts(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        Profile::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->post(route('posts.store'), [
            'media' => [UploadedFile::fake()->image('pic.jpg', 600, 600)],
            'caption' => 'Initial #alpha #beta',
        ]);

        $post = Post::first();
        $filePath = $post->media->first()->file_path;

        // Edit caption: remove #beta, add #gamma
        $this->actingAs($user)
            ->put(route('posts.update', $post), [
                'caption' => 'Updated #alpha #gamma',
                'location' => 'Studio',
                'comments_disabled' => '1',
            ])
            ->assertRedirect(route('posts.show', $post));

        $post->refresh();
        $this->assertSame('Studio', $post->location);
        $this->assertTrue($post->comments_disabled);
        $this->assertSame(['alpha', 'gamma'], $post->hashtags->pluck('name')->sort()->values()->all());
        $this->assertSame(0, Hashtag::where('name', 'beta')->value('posts_count'));
        $this->assertSame(1, Hashtag::where('name', 'gamma')->value('posts_count'));

        // Delete post
        $this->actingAs($user)
            ->delete(route('posts.destroy', $post))
            ->assertRedirect(route('profile.show', $user));

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
        Storage::disk('public')->assertMissing($filePath);
        $this->assertSame(0, $user->fresh()->profile->posts_count);
        $this->assertSame(0, Hashtag::where('name', 'alpha')->value('posts_count'));
    }

    public function test_post_policy_blocks_unauthorized_edits_deletes_and_private_views(): void
    {
        $owner = User::factory()->create();
        Profile::factory()->privateAccount()->create(['user_id' => $owner->id]);
        $post = Post::factory()->create(['user_id' => $owner->id, 'caption' => 'Private owner post']);

        $other = User::factory()->create();
        Profile::factory()->create(['user_id' => $other->id]);

        // Non-follower cannot view private author's post
        $this->actingAs($other)->get(route('posts.show', $post))->assertStatus(403);

        // Other user cannot edit, update, or delete
        $this->actingAs($other)->get(route('posts.edit', $post))->assertStatus(403);
        $this->actingAs($other)->put(route('posts.update', $post), ['caption' => 'Hacked'])->assertStatus(403);
        $this->actingAs($other)->delete(route('posts.destroy', $post))->assertStatus(403);

        // Follower can view private author's post
        Follow::create(['follower_id' => $other->id, 'following_id' => $owner->id]);
        $this->actingAs($other)->get(route('posts.show', $post))->assertStatus(200)->assertSee('Private owner post');
    }

    public function test_home_feed_shows_followed_and_own_posts_and_supports_json_pagination(): void
    {
        $viewer = User::factory()->create();
        Profile::factory()->create(['user_id' => $viewer->id]);

        $followed = User::factory()->create(['username' => 'followed_creator']);
        Profile::factory()->create(['user_id' => $followed->id]);
        Follow::create(['follower_id' => $viewer->id, 'following_id' => $followed->id]);

        $stranger = User::factory()->create(['username' => 'unfollowed_user']);
        Profile::factory()->create(['user_id' => $stranger->id]);

        $blocked = User::factory()->create(['username' => 'blocked_user']);
        Profile::factory()->create(['user_id' => $blocked->id]);
        Follow::create(['follower_id' => $viewer->id, 'following_id' => $blocked->id]);
        Block::create(['blocker_id' => $viewer->id, 'blocked_id' => $blocked->id]);

        // Create 11 posts from followed user to trigger pagination (10 per page) + 1 own post
        for ($i = 1; $i <= 11; $i++) {
            Post::factory()->create([
                'user_id' => $followed->id,
                'caption' => "Followed post #{$i}",
                'created_at' => now()->subMinutes(20 - $i),
            ]);
        }
        Post::factory()->create([
            'user_id' => $viewer->id,
            'caption' => 'Viewer newest own post',
            'created_at' => now(),
        ]);
        Post::factory()->create(['user_id' => $stranger->id, 'caption' => 'Stranger hidden post']);
        Post::factory()->create(['user_id' => $blocked->id, 'caption' => 'Blocked hidden post']);

        $this->actingAs($viewer)
            ->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Viewer newest own post')
            ->assertSee('Load More Posts')
            ->assertSee('@unfollowed_user') // appears in Suggested Accounts
            ->assertDontSee('Stranger hidden post')
            ->assertDontSee('Blocked hidden post');

        // JSON pagination page 2
        $jsonResponse = $this->actingAs($viewer)
            ->getJson(route('home', ['page' => 2]))
            ->assertStatus(200)
            ->assertJsonStructure(['html', 'has_more', 'next_page']);

        $this->assertFalse($jsonResponse->json('has_more'));
        $this->assertStringContainsString('Followed post #', $jsonResponse->json('html'));
    }
}
