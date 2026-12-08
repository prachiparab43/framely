<?php

namespace App\Http\Controllers;

use App\Services\FeedService;
use App\Services\StoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly FeedService $feedService,
        private readonly StoryService $storyService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user()->load('profile');
        $posts = $this->feedService->homeFeedFor($user, 10);

        if ($request->wantsJson()) {
            $html = '';
            foreach ($posts as $post) {
                $html .= view('partials.post-card', ['post' => $post])->render();
            }

            return response()->json([
                'html' => $html,
                'has_more' => $posts->hasMorePages(),
                'next_page' => $posts->hasMorePages() ? $posts->currentPage() + 1 : null,
            ]);
        }

        $suggestedUsers = $this->feedService->suggestedAccountsFor($user, 5);
        $storyTrayUsers = $this->storyService->activeStoriesTrayFor($user);

        return view('home', [
            'user' => $user,
            'posts' => $posts,
            'suggestedUsers' => $suggestedUsers,
            'storyTrayUsers' => $storyTrayUsers,
        ]);
    }
}
