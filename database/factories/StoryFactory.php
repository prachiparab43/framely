<?php

namespace Database\Factories;

use App\Models\Story;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Story>
 */
class StoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'media_path' => 'stories/'.Str::uuid().'.jpg',
            'media_type' => 'image',
            'mime_type' => 'image/jpeg',
            'caption' => fake()->optional(0.5)->sentence(6),
            'expires_at' => now()->addHours(24),
            'views_count' => 0,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'expires_at' => now()->subHours(2),
        ]);
    }
}
