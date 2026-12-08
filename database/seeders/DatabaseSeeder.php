<?php

namespace Database\Seeders;

use App\Models\Block;
use App\Models\Comment;
use App\Models\Conversation;
use App\Models\Follow;
use App\Models\FollowRequest;
use App\Models\Hashtag;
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
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (User::where('email', 'alex@framely.test')->exists()) {
            return;
        }

        DB::transaction(function (): void {
            $samplePostImage = $this->ensureSampleImage('seed/sample-post.png', 1080, 1080, [52, 118, 209]);
            $sampleStoryImage = $this->ensureSampleImage('seed/sample-story.png', 720, 1280, [224, 96, 121]);

            $alex = User::factory()->create([
                'name' => 'Alex Rivera',
                'username' => 'alex_rivera',
                'email' => 'alex@framely.test',
                'password' => Hash::make('Password123!'),
            ]);
            Profile::factory()->create([
                'user_id' => $alex->id,
                'bio' => 'Street & landscape photography. Coffee enthusiast.',
                'website' => 'https://framely.local',
                'is_private' => false,
            ]);

            $maya = User::factory()->create([
                'name' => 'Maya Lin',
                'username' => 'maya_lin',
                'email' => 'maya@framely.test',
                'password' => Hash::make('Password123!'),
            ]);
            Profile::factory()->privateAccount()->create([
                'user_id' => $maya->id,
                'bio' => 'Minimalist design & analog film.',
            ]);

            $sam = User::factory()->create([
                'name' => 'Samir Patel',
                'username' => 'samir_p',
                'email' => 'samir@framely.test',
                'password' => Hash::make('Password123!'),
            ]);
            Profile::factory()->create([
                'user_id' => $sam->id,
                'bio' => 'Full-stack builder & weekend hiker.',
            ]);

            $extraUsers = User::factory(5)->create();
            foreach ($extraUsers as $extraUser) {
                Profile::factory()->create(['user_id' => $extraUser->id]);
            }

            // Follow graph
            Follow::create(['follower_id' => $alex->id, 'following_id' => $sam->id]);
            Follow::create(['follower_id' => $sam->id, 'following_id' => $alex->id]);
            FollowRequest::create([
                'requester_id' => $alex->id,
                'target_id' => $maya->id,
                'status' => 'pending',
            ]);

            // Hashtags
            $photography = Hashtag::create(['name' => 'photography', 'posts_count' => 2]);
            $nature = Hashtag::create(['name' => 'nature', 'posts_count' => 1]);
            $minimal = Hashtag::create(['name' => 'minimal', 'posts_count' => 1]);

            // Posts & Media
            $post1 = Post::create([
                'user_id' => $alex->id,
                'caption' => 'Golden hour in the city #photography #minimal',
                'location' => 'Downtown',
                'likes_count' => 1,
                'comments_count' => 2,
            ]);
            PostMedia::create([
                'post_id' => $post1->id,
                'media_type' => 'image',
                'file_path' => $samplePostImage,
                'mime_type' => 'image/png',
                'width' => 1080,
                'height' => 1080,
                'sort_order' => 0,
            ]);
            $post1->hashtags()->attach([$photography->id, $minimal->id]);

            $post2 = Post::create([
                'user_id' => $sam->id,
                'caption' => 'Morning trail views #photography #nature',
                'location' => 'Ridge Trail',
                'likes_count' => 1,
                'comments_count' => 0,
            ]);
            PostMedia::create([
                'post_id' => $post2->id,
                'media_type' => 'image',
                'file_path' => $samplePostImage,
                'mime_type' => 'image/png',
                'width' => 1080,
                'height' => 1080,
                'sort_order' => 0,
            ]);
            $post2->hashtags()->attach([$photography->id, $nature->id]);

            // Sync profile counters
            $alex->profile->update(['followers_count' => 1, 'following_count' => 1, 'posts_count' => 1]);
            $sam->profile->update(['followers_count' => 1, 'following_count' => 1, 'posts_count' => 1]);

            // Likes, Saved Posts, Comments + Replies
            $post1->likedByUsers()->attach($sam->id);
            $post2->likedByUsers()->attach($alex->id);
            SavedPost::create(['user_id' => $alex->id, 'post_id' => $post2->id]);

            $parentComment = Comment::create([
                'post_id' => $post1->id,
                'user_id' => $sam->id,
                'body' => 'Great lighting on this shot!',
            ]);
            Comment::create([
                'post_id' => $post1->id,
                'user_id' => $alex->id,
                'parent_id' => $parentComment->id,
                'body' => 'Thanks Samir!',
            ]);

            // Stories & Views
            $story = Story::create([
                'user_id' => $alex->id,
                'media_path' => $sampleStoryImage,
                'media_type' => 'image',
                'mime_type' => 'image/png',
                'caption' => 'Behind the scenes',
                'expires_at' => now()->addHours(24),
                'views_count' => 1,
            ]);
            StoryView::create([
                'story_id' => $story->id,
                'viewer_id' => $sam->id,
                'viewed_at' => now(),
            ]);

            // Notifications
            Notification::create([
                'user_id' => $alex->id,
                'actor_id' => $sam->id,
                'type' => 'post_like',
                'notifiable_type' => Post::class,
                'notifiable_id' => $post1->id,
                'data' => ['excerpt' => 'liked your post'],
            ]);

            // Direct Conversation & Message
            $conversation = Conversation::create([
                'type' => 'direct',
                'direct_key' => Conversation::directKeyFor($alex->id, $sam->id),
                'last_message_at' => now(),
            ]);
            $conversation->participants()->attach([$alex->id, $sam->id]);
            Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $sam->id,
                'body' => 'Hey Alex, awesome photo today!',
            ]);

            // Block & Report sample
            $blockedUser = $extraUsers->last();
            Block::create(['blocker_id' => $alex->id, 'blocked_id' => $blockedUser->id]);
            Report::create([
                'reporter_id' => $alex->id,
                'reportable_type' => User::class,
                'reportable_id' => $blockedUser->id,
                'reason' => 'spam',
                'details' => 'Sample seed report record.',
                'status' => 'pending',
            ]);
        });
    }

    /**
     * Create a lightweight valid PNG on the public disk if GD is available.
     *
     * @param  array{0: int, 1: int, 2: int}  $rgb
     */
    private function ensureSampleImage(string $relativePath, int $width, int $height, array $rgb): string
    {
        $disk = Storage::disk('public');
        if ($disk->exists($relativePath)) {
            return $relativePath;
        }

        if (function_exists('imagecreatetruecolor')) {
            $img = imagecreatetruecolor($width, $height);
            $color = imagecolorallocate($img, $rgb[0], $rgb[1], $rgb[2]);
            imagefill($img, 0, 0, $color);
            ob_start();
            imagepng($img);
            $binary = ob_get_clean();
            imagedestroy($img);

            if ($binary !== false) {
                $disk->put($relativePath, $binary);
            }
        }

        return $relativePath;
    }
}
