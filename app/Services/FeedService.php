<?php

namespace App\Services;

use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class FeedService
{
    /**
     * Fetch chronological posts from the user and accounts they follow.
     */
    public function homeFeedFor(User $user, int $perPage = 10): LengthAwarePaginator
    {
        $followingIds = $user->following()->pluck('users.id')->all();
        $blockedIds = $this->allBlockedIdsFor($user);

        $authorIds = array_values(array_diff(
            array_unique(array_merge([$user->id], $followingIds)),
            $blockedIds
        ));

        return Post::query()
            ->visible()
            ->whereIn('user_id', $authorIds)
            ->with([
                'user.profile',
                'media',
                'hashtags',
            ])
            ->withExists([
                'likes as is_liked_by_auth' => fn ($q) => $q->where('user_id', $user->id),
                'savedByUsers as is_saved_by_auth' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Fetch suggested public/active accounts not yet followed or blocked.
     *
     * @return Collection<int, User>
     */
    public function suggestedAccountsFor(User $user, int $limit = 5): Collection
    {
        $followingIds = $user->following()->pluck('users.id')->all();
        $pendingIds = $user->sentFollowRequests()
            ->where('status', 'pending')
            ->pluck('target_id')
            ->all();
        $blockedIds = $this->allBlockedIdsFor($user);

        $excludedIds = array_unique(array_merge(
            [$user->id],
            $followingIds,
            $pendingIds,
            $blockedIds
        ));

        return User::query()
            ->whereNotIn('id', $excludedIds)
            ->whereNotNull('email_verified_at')
            ->with('profile')
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * @return list<int>
     */
    public function allBlockedIdsFor(User $user): array
    {
        $blockedByMe = $user->blockedUsers()->pluck('users.id')->all();
        $blockingMe = $user->blockedByUsers()->pluck('users.id')->all();

        return array_values(array_unique(array_merge($blockedByMe, $blockingMe)));
    }
}
