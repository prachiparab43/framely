<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'caption' => fake()->sentence(12),
            'location' => fake()->optional(0.4)->city(),
            'is_archived' => false,
            'comments_disabled' => false,
            'likes_count' => 0,
            'comments_count' => 0,
        ];
    }
}
