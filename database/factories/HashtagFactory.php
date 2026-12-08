<?php

namespace Database\Factories;

use App\Models\Hashtag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Hashtag>
 */
class HashtagFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => strtolower(fake()->unique()->lexify('tag_??????')),
            'posts_count' => 0,
        ];
    }
}
