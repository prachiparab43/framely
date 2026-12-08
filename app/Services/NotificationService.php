<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

class NotificationService
{
    /**
     * Record a social notification unless the actor is the recipient or blocked.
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

    public function listFor(User $user, int $perPage = 20): LengthAwarePaginator
    {
        $blockedByMe = $user->blockedUsers()->pluck('users.id')->all();
        $blockingMe = $user->blockedByUsers()->pluck('users.id')->all();
        $blockedIds = array_values(array_unique(array_merge($blockedByMe, $blockingMe)));

        return $user->socialNotifications()
            ->when($blockedIds !== [], fn ($q) => $q->whereNotIn('actor_id', $blockedIds))
            ->with(['actor.profile', 'notifiable'])
            ->latest()
            ->paginate($perPage);
    }

    public function unreadCountFor(User $user): int
    {
        return $user->socialNotifications()->unread()->count();
    }

    public function markAsRead(Notification $notification): void
    {
        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }
    }

    public function markAllAsRead(User $user): int
    {
        return $user->socialNotifications()
            ->unread()
            ->update(['read_at' => now()]);
    }
}
