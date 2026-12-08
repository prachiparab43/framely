<?php

namespace App\Services;

use App\Models\Story;
use App\Models\StoryView;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class StoryService
{
    public function __construct(private readonly FeedService $feedService) {}

    /**
     * Fetch users (self + followed) who currently have active non-expired stories.
     *
     * @return Collection<int, User>
     */
    public function activeStoriesTrayFor(User $viewer): Collection
    {
        $followingIds = $viewer->following()->pluck('users.id')->all();
        $blockedIds = $this->feedService->allBlockedIdsFor($viewer);

        $candidateIds = array_values(array_diff(
            array_unique(array_merge([$viewer->id], $followingIds)),
            $blockedIds
        ));

        $users = User::query()
            ->whereIn('id', $candidateIds)
            ->whereHas('stories', fn ($q) => $q->active())
            ->with([
                'profile',
                'stories' => fn ($q) => $q->active()
                    ->withExists(['views as is_viewed_by_auth' => fn ($vq) => $vq->where('viewer_id', $viewer->id)])
                    ->oldest(),
            ])
            ->get();

        return $users->sortBy(function (User $storyUser) use ($viewer): string {
            $hasUnseen = $storyUser->stories->contains(fn (Story $s) => ! (bool) $s->is_viewed_by_auth);
            $selfPriority = $storyUser->id === $viewer->id ? '0' : '1';
            $unseenPriority = $hasUnseen ? '0' : '1';

            return $selfPriority.'_'.$unseenPriority.'_'.$storyUser->username;
        })->values();
    }

    /**
     * Fetch active stories for an author, marking unseen/viewed status for $viewer.
     *
     * @return Collection<int, Story>
     */
    public function activeStoriesForAuthor(User $viewer, User $author): Collection
    {
        $query = $author->stories()
            ->active()
            ->withExists(['views as is_viewed_by_auth' => fn ($vq) => $vq->where('viewer_id', $viewer->id)])
            ->oldest();

        if ($viewer->id === $author->id) {
            $query->with(['views.viewer.profile']);
        }

        return $query->get();
    }

    /**
     * Record a unique story view (ignoring author self-views).
     *
     * @return array{recorded: bool, views_count: int}
     */
    public function recordView(User $viewer, Story $story): array
    {
        if ($viewer->id === $story->user_id) {
            return [
                'recorded' => false,
                'views_count' => (int) $story->views_count,
            ];
        }

        return DB::transaction(function () use ($viewer, $story): array {
            $view = StoryView::firstOrCreate(
                ['story_id' => $story->id, 'viewer_id' => $viewer->id],
                ['viewed_at' => now()]
            );

            if ($view->wasRecentlyCreated) {
                Story::where('id', $story->id)->increment('views_count');
            }

            return [
                'recorded' => $view->wasRecentlyCreated,
                'views_count' => (int) $story->fresh()->views_count,
            ];
        });
    }
}
