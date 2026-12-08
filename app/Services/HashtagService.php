<?php

namespace App\Services;

use App\Models\Hashtag;
use App\Models\Post;
use Illuminate\Support\Facades\Cache;

class HashtagService
{
    /**
     * Extract unique normalized lowercase hashtag names from a caption.
     *
     * @return list<string>
     */
    public function extractNames(?string $caption): array
    {
        if (! $caption) {
            return [];
        }

        preg_match_all('/(?<![\w#])#([a-zA-Z0-9_]{1,50})/', $caption, $matches);
        if (empty($matches[1])) {
            return [];
        }

        return array_values(array_unique(array_map('strtolower', $matches[1])));
    }

    /**
     * Sync hashtags for a post and maintain posts_count accurately.
     */
    public function syncForPost(Post $post, ?string $caption): void
    {
        $oldIds = $post->hashtags()->pluck('hashtags.id')->all();
        $names = $this->extractNames($caption);

        $newIds = [];
        foreach ($names as $name) {
            $hashtag = Hashtag::firstOrCreate(['name' => $name]);
            $newIds[] = $hashtag->id;
        }

        $post->hashtags()->sync($newIds);

        $addedIds = array_diff($newIds, $oldIds);
        $removedIds = array_diff($oldIds, $newIds);

        if ($addedIds !== []) {
            Hashtag::whereIn('id', $addedIds)->increment('posts_count');
        }

        if ($removedIds !== []) {
            Hashtag::whereIn('id', $removedIds)
                ->where('posts_count', '>', 0)
                ->decrement('posts_count');
        }

        $this->forgetTrendingCache();
    }

    /**
     * Decrement hashtag post counts right before a post is deleted.
     */
    public function detachBeforeDelete(Post $post): void
    {
        $hashtagIds = $post->hashtags()->pluck('hashtags.id')->all();
        if ($hashtagIds === []) {
            return;
        }

        $post->hashtags()->detach();
        Hashtag::whereIn('id', $hashtagIds)
            ->where('posts_count', '>', 0)
            ->decrement('posts_count');

        $this->forgetTrendingCache();
    }

    private function forgetTrendingCache(): void
    {
        foreach ([6, 8, 10] as $limit) {
            Cache::forget("explore:trending_hashtags:{$limit}");
        }
    }
}
