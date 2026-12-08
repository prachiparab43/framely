<?php

namespace App\Http\Controllers;

use App\Services\ExploreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(private readonly ExploreService $exploreService) {}

    public function index(Request $request): View|JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:all,users,hashtags,posts'],
        ]);

        $query = (string) ($validated['q'] ?? '');
        $type = (string) ($validated['type'] ?? 'all');
        $viewer = $request->user();

        if ($request->wantsJson()) {
            $results = $this->exploreService->search($viewer, $query, 5, 5, 0);

            return response()->json([
                'users' => $results['users']->map(fn ($user) => [
                    'username' => $user->username,
                    'name' => $user->name,
                    'url' => route('profile.show', $user),
                    'avatar_url' => $user->avatarUrl(),
                ])->values(),
                'hashtags' => $results['hashtags']->map(fn ($tag) => [
                    'name' => $tag->name,
                    'posts_count' => $tag->posts_count,
                    'url' => route('explore.hashtag', $tag->name),
                ])->values(),
            ]);
        }

        $results = $this->exploreService->search($viewer, $query);

        return view('search.index', [
            'query' => $query,
            'type' => $type,
            'users' => $results['users'],
            'hashtags' => $results['hashtags'],
            'posts' => $results['posts'],
            'cleanTerm' => $results['cleanTerm'],
            'trendingHashtags' => $this->exploreService->trendingHashtags(8),
        ]);
    }
}
