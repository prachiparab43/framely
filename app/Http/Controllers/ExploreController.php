<?php

namespace App\Http\Controllers;

use App\Models\Hashtag;
use App\Services\ExploreService;
use App\Services\FeedService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExploreController extends Controller
{
    public function __construct(
        private readonly ExploreService $exploreService,
        private readonly FeedService $feedService
    ) {}

    public function index(Request $request): View
    {
        $viewer = $request->user();

        return view('explore.index', [
            'posts' => $this->exploreService->explorePostsFor($viewer, 18),
            'trendingHashtags' => $this->exploreService->trendingHashtags(10),
            'suggestedUsers' => $this->feedService->suggestedAccountsFor($viewer, 8),
            'activeHashtag' => null,
        ]);
    }

    public function hashtag(Request $request, string $tag): View
    {
        $viewer = $request->user();
        $normalized = strtolower(ltrim(trim($tag), '#'));
        $hashtag = Hashtag::where('name', $normalized)->first();

        $posts = $hashtag
            ? $this->exploreService->postsForHashtag($viewer, $hashtag, 18)
            : null;

        return view('explore.index', [
            'posts' => $posts,
            'trendingHashtags' => $this->exploreService->trendingHashtags(10),
            'suggestedUsers' => $this->feedService->suggestedAccountsFor($viewer, 6),
            'activeHashtag' => $hashtag ?? new Hashtag(['name' => $normalized, 'posts_count' => 0]),
        ]);
    }
}
