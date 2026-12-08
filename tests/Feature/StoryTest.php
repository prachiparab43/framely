<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Follow;
use App\Models\Profile;
use App\Models\Story;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_user_can_upload_image_story_with_24h_expiry(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['username' => 'story_creator']);
        Profile::factory()->create(['user_id' => $user->id]);

        $image = UploadedFile::fake()->image('story.jpg', 1400, 2200);

        $this->actingAs($user)
            ->post(route('stories.store'), [
                'media' => $image,
                'caption' => 'Morning view',
            ])
            ->assertRedirect(route('home'));

        $story = Story::firstOrFail();
        $this->assertSame('image', $story->media_type);
        $this->assertTrue($story->expires_at->greaterThan(now()->addHours(23)));
        Storage::disk('public')->assertExists($story->media_path);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Your Story');
    }

    public function test_video_story_upload_and_spoofed_media_rejection(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        Profile::factory()->create(['user_id' => $user->id]);

        $mp4Header = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom";
        $video = UploadedFile::fake()->createWithContent('clip.mp4', $mp4Header);

        $this->actingAs($user)
            ->post(route('stories.store'), ['media' => $video])
            ->assertRedirect(route('home'));

        $story = Story::firstOrFail();
        $this->assertSame('video', $story->media_type);
        Storage::disk('public')->assertExists($story->media_path);

        $spoofed = UploadedFile::fake()->createWithContent('bad.jpg', '<?php phpinfo(); ?>');
        $this->actingAs($user)
            ->post(route('stories.store'), ['media' => $spoofed])
            ->assertSessionHasErrors('media');
    }

    public function test_expired_stories_are_hidden_and_cannot_be_viewed(): void
    {
        $author = User::factory()->create(['username' => 'expired_author']);
        Profile::factory()->create(['user_id' => $author->id]);

        $viewer = User::factory()->create();
        Profile::factory()->create(['user_id' => $viewer->id]);
        Follow::create(['follower_id' => $viewer->id, 'following_id' => $author->id]);

        $expired = Story::factory()->expired()->create(['user_id' => $author->id]);

        $this->actingAs($viewer)
            ->get(route('home'))
            ->assertStatus(200)
            ->assertDontSee($author->username);

        $this->actingAs($viewer)
            ->postJson(route('stories.view', $expired))
            ->assertStatus(403);
    }

    public function test_story_view_tracking_is_deduplicated_and_excludes_self_views(): void
    {
        $author = User::factory()->create(['username' => 'active_author']);
        Profile::factory()->create(['user_id' => $author->id]);
        $story = Story::factory()->create(['user_id' => $author->id]);

        $viewer = User::factory()->create();
        Profile::factory()->create(['user_id' => $viewer->id]);

        // Author self-view does not increment views_count
        $this->actingAs($author)
            ->postJson(route('stories.view', $story))
            ->assertStatus(200)
            ->assertJson(['recorded' => false, 'views_count' => 0]);

        // Viewer first view increments views_count to 1
        $this->actingAs($viewer)
            ->postJson(route('stories.view', $story))
            ->assertStatus(200)
            ->assertJson(['recorded' => true, 'views_count' => 1]);

        // Repeat view by same viewer does not double-count
        $this->actingAs($viewer)
            ->postJson(route('stories.view', $story))
            ->assertStatus(200)
            ->assertJson(['recorded' => false, 'views_count' => 1]);

        $this->assertDatabaseCount('story_views', 1);
    }

    public function test_story_privacy_blocks_and_owner_delete(): void
    {
        Storage::fake('public');

        $privateOwner = User::factory()->create(['username' => 'priv_story']);
        Profile::factory()->privateAccount()->create(['user_id' => $privateOwner->id]);

        $this->actingAs($privateOwner)->post(route('stories.store'), [
            'media' => UploadedFile::fake()->image('priv.jpg', 500, 800),
        ]);
        $story = Story::firstOrFail();

        $stranger = User::factory()->create();
        Profile::factory()->create(['user_id' => $stranger->id]);

        // Stranger cannot view private story or delete it
        $this->actingAs($stranger)->get(route('stories.show', $privateOwner))->assertStatus(403);
        $this->actingAs($stranger)->postJson(route('stories.view', $story))->assertStatus(403);
        $this->actingAs($stranger)->delete(route('stories.destroy', $story))->assertStatus(403);

        // Follower can view (unless blocked)
        Follow::create(['follower_id' => $stranger->id, 'following_id' => $privateOwner->id]);
        $this->actingAs($stranger)->get(route('stories.show', $privateOwner))->assertStatus(200);

        Block::create(['blocker_id' => $privateOwner->id, 'blocked_id' => $stranger->id]);
        $this->actingAs($stranger)->get(route('stories.show', $privateOwner))->assertStatus(403);

        // Owner deletes story and media file
        $path = $story->media_path;
        $this->actingAs($privateOwner)->delete(route('stories.destroy', $story))->assertRedirect(route('home'));
        $this->assertDatabaseMissing('stories', ['id' => $story->id]);
        Storage::disk('public')->assertMissing($path);
    }
}
