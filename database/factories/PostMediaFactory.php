<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\PostMedia;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PostMedia>
 */
class PostMediaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'post_id' => Post::factory(),
            'media_type' => 'image',
            'file_path' => 'posts/'.Str::uuid().'.jpg',
            'thumbnail_path' => null,
            'mime_type' => 'image/jpeg',
            'file_size' => fake()->numberBetween(50_000, 1_500_000),
            'width' => 1080,
            'height' => 1080,
            'sort_order' => 0,
        ];
    }
}
