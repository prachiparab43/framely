<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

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

        $notification = Notification::create([
            'user_id' => $recipient->id,
            'actor_id' => $actor->id,
            'type' => $type,
            'notifiable_type' => $notifiable ? $notifiable::class : null,
            'notifiable_id' => $notifiable?->getKey(),
            'data' => $data,
        ]);

        Cache::forget("user:{$recipient->id}:unread_notifications");

        return $notification;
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
        return Cache::remember(
            "user:{$user->id}:unread_notifications",
            now()->addMinutes(2),
            fn () => $user->socialNotifications()->unread()->count()
        );
    }

    public function markAsRead(Notification $notification): void
    {
        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
            Cache::forget("user:{$notification->user_id}:unread_notifications");
        }
    }

    public function markAllAsRead(User $user): int
    {
        $updated = $user->socialNotifications()
            ->unread()
            ->update(['read_at' => now()]);

        Cache::forget("user:{$user->id}:unread_notifications");

        return $updated;
    }
}
