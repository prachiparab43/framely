<?php

namespace App\Services;

use App\Models\Hashtag;
use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class ExploreService
{
    public function __construct(private readonly FeedService $feedService) {}

    /**
     * Fetch public non-archived posts from non-blocked accounts for Explore.
     */
    public function explorePostsFor(User $viewer, int $perPage = 18): LengthAwarePaginator
    {
        $blockedIds = $this->feedService->allBlockedIdsFor($viewer);

        return Post::query()
            ->visible()
            ->when($blockedIds !== [], fn ($q) => $q->whereNotIn('user_id', $blockedIds))
            ->whereHas('user.profile', fn ($q) => $q->where('is_private', false))
            ->with(['user.profile', 'media', 'hashtags'])
            ->orderByDesc('likes_count')
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Fetch posts for a specific hashtag visible to the viewer.
     */
    public function postsForHashtag(User $viewer, Hashtag $hashtag, int $perPage = 18): LengthAwarePaginator
    {
        $blockedIds = $this->feedService->allBlockedIdsFor($viewer);
        $followingIds = $viewer->following()->pluck('users.id')->all();
        $allowedPrivateAuthors = array_unique(array_merge([$viewer->id], $followingIds));

        return $hashtag->posts()
            ->visible()
            ->when($blockedIds !== [], fn ($q) => $q->whereNotIn('posts.user_id', $blockedIds))
            ->where(function ($query) use ($allowedPrivateAuthors) {
                $query->whereIn('posts.user_id', $allowedPrivateAuthors)
                    ->orWhereHas('user.profile', fn ($q) => $q->where('is_private', false));
            })
            ->with(['user.profile', 'media', 'hashtags'])
            ->latest('posts.created_at')
            ->paginate($perPage);
    }

    /**
     * @return Collection<int, Hashtag>
     */
    public function trendingHashtags(int $limit = 10): Collection
    {
        $cacheKey = "explore:trending_hashtags:{$limit}";
        $cached = Cache::get($cacheKey);

        // Cache plain attribute arrays so strict unserialization (serializable_classes => false) never fails.
        if (! is_array($cached)) {
            $cached = Hashtag::query()
                ->where('posts_count', '>', 0)
                ->orderByDesc('posts_count')
                ->orderBy('name')
                ->limit($limit)
                ->get(['id', 'name', 'posts_count'])
                ->map(fn (Hashtag $tag): array => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'posts_count' => $tag->posts_count,
                ])
                ->all();

            Cache::put($cacheKey, $cached, now()->addMinutes(5));
        }

        return Hashtag::hydrate($cached);
    }

    /**
     * Search users, hashtags, and visible posts safely.
     *
     * @return array{users: Collection<int, User>, hashtags: Collection<int, Hashtag>, posts: Collection<int, Post>, cleanTerm: string}
     */
    public function search(User $viewer, string $rawQuery, int $userLimit = 15, int $tagLimit = 12, int $postLimit = 18): array
    {
        $trimmed = trim($rawQuery);
        $cleanTerm = ltrim($trimmed, '@#');
        $blockedIds = $this->feedService->allBlockedIdsFor($viewer);

        if ($cleanTerm === '') {
            return [
                'users' => new Collection(),
                'hashtags' => new Collection(),
                'posts' => new Collection(),
                'cleanTerm' => '',
            ];
        }

        $escaped = $this->escapeLike($cleanTerm);
        $likePattern = "%{$escaped}%";
        $isTagQuery = str_starts_with($trimmed, '#');
        $isUserQuery = str_starts_with($trimmed, '@');

        $users = $isTagQuery
            ? new Collection()
            : User::query()
                ->whereNotNull('email_verified_at')
                ->when($blockedIds !== [], fn ($q) => $q->whereNotIn('id', $blockedIds))
                ->where(function ($query) use ($likePattern) {
                    $query->where('username', 'like', $likePattern)
                        ->orWhere('name', 'like', $likePattern);
                })
                ->with('profile')
                ->orderByRaw('CASE WHEN username LIKE ? THEN 0 ELSE 1 END', [$escaped.'%'])
                ->limit($userLimit)
                ->get();

        $hashtags = $isUserQuery
            ? new Collection()
            : Hashtag::query()
                ->where('posts_count', '>', 0)
                ->where('name', 'like', $likePattern)
                ->orderByDesc('posts_count')
                ->limit($tagLimit)
                ->get();

        $followingIds = $viewer->following()->pluck('users.id')->all();
        $allowedPrivateAuthors = array_unique(array_merge([$viewer->id], $followingIds));

        $posts = $isUserQuery
            ? new Collection()
            : Post::query()
                ->visible()
                ->when($blockedIds !== [], fn ($q) => $q->whereNotIn('user_id', $blockedIds))
                ->where(function ($query) use ($allowedPrivateAuthors) {
                    $query->whereIn('user_id', $allowedPrivateAuthors)
                        ->orWhereHas('user.profile', fn ($q) => $q->where('is_private', false));
                })
                ->where(function ($query) use ($likePattern) {
                    $query->where('caption', 'like', $likePattern)
                        ->orWhereHas('hashtags', fn ($q) => $q->where('name', 'like', $likePattern));
                })
                ->with(['user.profile', 'media'])
                ->latest()
                ->limit($postLimit)
                ->get();

        return [
            'users' => $users,
            'hashtags' => $hashtags,
            'posts' => $posts,
            'cleanTerm' => $cleanTerm,
        ];
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
