<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'bio' => fake()->sentence(10),
            'website' => fake()->optional(0.5)->url(),
            'avatar_path' => null,
            'is_private' => false,
            'followers_count' => 0,
            'following_count' => 0,
            'posts_count' => 0,
        ];
    }

    public function privateAccount(): static
    {
        return $this->state(fn () => ['is_private' => true]);
    }
}
