<?php

namespace Database\Factories;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'actor_id' => User::factory(),
            'type' => 'new_follower',
            'notifiable_type' => null,
            'notifiable_id' => null,
            'data' => ['message' => 'started following you'],
            'read_at' => null,
        ];
    }
}
