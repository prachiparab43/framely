<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class NotificationService
{
    /**
     * Record a social notification unless the actor is the recipient.
     *
     * @param  array<string, mixed>  $data
     */
    public function record(
        User $recipient,
        User $actor,
        string $type,
        ?Model $notifiable = null,
        array $data = []
    ): ?Notification {
        if ($recipient->id === $actor->id) {
            return null;
        }

        if ($recipient->hasBlocked($actor) || $actor->hasBlocked($recipient)) {
            return null;
        }

        return Notification::create([
            'user_id' => $recipient->id,
            'actor_id' => $actor->id,
            'type' => $type,
            'notifiable_type' => $notifiable ? $notifiable::class : null,
            'notifiable_id' => $notifiable?->getKey(),
            'data' => $data,
        ]);
    }
}
