<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Follow;
use App\Models\Post;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_user_can_view_and_edit_own_profile(): void
    {
        $user = User::factory()->create(['username' => 'alex_demo']);
        Profile::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('profile.show', $user))
            ->assertStatus(200)
            ->assertSee('@alex_demo')
            ->assertSee('Edit Profile');

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertStatus(200)
            ->assertSee('Edit Profile');

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Alex Updated',
                'username' => 'alex_updated',
                'bio' => 'New creative bio.',
                'website' => 'https://example.org',
                'is_private' => '1',
            ])
            ->assertRedirect(route('profile.show', 'alex_updated'));

        $user->refresh();
        $this->assertSame('Alex Updated', $user->name);
        $this->assertSame('alex_updated', $user->username);
        $this->assertSame('New creative bio.', $user->profile->bio);
        $this->assertSame('https://example.org', $user->profile->website);
        $this->assertTrue($user->profile->is_private);
    }

    public function test_profile_update_rejects_javascript_urls_and_duplicate_usernames(): void
    {
        $alice = User::factory()->create(['username' => 'alice_one']);
        Profile::factory()->create(['user_id' => $alice->id]);

        $bob = User::factory()->create(['username' => 'bob_two']);
        Profile::factory()->create(['user_id' => $bob->id]);

        $this->actingAs($alice)
            ->put(route('profile.update'), [
                'name' => 'Alice',
                'username' => 'bob_two',
                'website' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors(['username', 'website']);
    }

    public function test_avatar_upload_resizes_image_replaces_old_and_supports_removal(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['username' => 'avatar_user']);
        Profile::factory()->create(['user_id' => $user->id]);

        $firstUpload = UploadedFile::fake()->image('portrait.jpg', 800, 600);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => $user->name,
                'username' => $user->username,
                'avatar' => $firstUpload,
            ])
            ->assertRedirect();

        $firstPath = $user->fresh()->profile->avatar_path;
        $this->assertNotNull($firstPath);
        $this->assertStringStartsWith('avatars/', $firstPath);
        Storage::disk('public')->assertExists($firstPath);

        if (function_exists('getimagesizefromstring')) {
            $dimensions = getimagesizefromstring(Storage::disk('public')->get($firstPath));
            $this->assertSame(400, $dimensions[0]);
            $this->assertSame(400, $dimensions[1]);
        }

        // Replace with a second avatar; old file must be deleted
        $secondUpload = UploadedFile::fake()->image('second.png', 500, 500);
        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => $user->name,
                'username' => $user->username,
                'avatar' => $secondUpload,
            ])
            ->assertRedirect();

        $secondPath = $user->fresh()->profile->avatar_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // Remove avatar
        $this->actingAs($user)
            ->delete(route('profile.avatar.destroy'))
            ->assertRedirect();

        $this->assertNull($user->fresh()->profile->avatar_path);
        Storage::disk('public')->assertMissing($secondPath);
    }

    public function test_spoofed_non_image_avatar_upload_is_rejected(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        Profile::factory()->create(['user_id' => $user->id]);

        $fakeImage = UploadedFile::fake()->createWithContent('malicious.jpg', '<?php echo "hacked"; ?>');

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => $user->name,
                'username' => $user->username,
                'avatar' => $fakeImage,
            ])
            ->assertSessionHasErrors('avatar');

        $this->assertNull($user->fresh()->profile->avatar_path);
    }

    public function test_private_profile_hides_posts_from_non_followers_and_allows_followers(): void
    {
        $owner = User::factory()->create(['username' => 'private_owner']);
        Profile::factory()->privateAccount()->create(['user_id' => $owner->id]);
        Post::factory()->create(['user_id' => $owner->id, 'caption' => 'Secret Follower Post']);

        $stranger = User::factory()->create();
        Profile::factory()->create(['user_id' => $stranger->id]);

        // Stranger sees private notice, not post
        $this->actingAs($stranger)
            ->get(route('profile.show', $owner))
            ->assertStatus(200)
            ->assertSee('This account is private')
            ->assertDontSee('Secret Follower Post');

        // Policy also blocks stranger from editing owner's profile
        $this->assertFalse($stranger->can('update', $owner->profile));
        $this->assertTrue($owner->can('update', $owner->profile));

        // Approved follower can see posts
        Follow::create(['follower_id' => $stranger->id, 'following_id' => $owner->id]);

        $this->actingAs($stranger)
            ->get(route('profile.show', $owner))
            ->assertStatus(200)
            ->assertDontSee('This account is private')
            ->assertSee('Secret Follower Post');
    }

    public function test_blocked_user_cannot_view_blocker_profile(): void
    {
        $owner = User::factory()->create(['username' => 'blocker_user']);
        Profile::factory()->create(['user_id' => $owner->id]);

        $blocked = User::factory()->create();
        Profile::factory()->create(['user_id' => $blocked->id]);

        Block::create(['blocker_id' => $owner->id, 'blocked_id' => $blocked->id]);

        $this->actingAs($blocked)
            ->get(route('profile.show', $owner))
            ->assertStatus(403);
    }
}
