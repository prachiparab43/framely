<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\SavedPost;
use App\Services\FeedService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SavedPostController extends Controller
{
    public function __construct(private readonly FeedService $feedService) {}

    public function index(Request $request): View
    {
        $viewer = $request->user();
        $blockedIds = $this->feedService->allBlockedIdsFor($viewer);
        $followingIds = $viewer->following()->pluck('users.id')->all();
        $allowedPrivateAuthors = array_values(array_unique(array_merge([$viewer->id], $followingIds)));

        $posts = $viewer
            ->savedPosts()
            ->visible()
            ->when($blockedIds !== [], fn ($q) => $q->whereNotIn('posts.user_id', $blockedIds))
            ->where(function ($query) use ($allowedPrivateAuthors) {
                $query->whereIn('posts.user_id', $allowedPrivateAuthors)
                    ->orWhereDoesntHave('user.profile')
                    ->orWhereHas('user.profile', fn ($q) => $q->where('is_private', false));
            })
            ->with(['media', 'user.profile'])
            ->orderByDesc('saved_posts.created_at')
            ->paginate(12);

        return view('saved.index', [
            'posts' => $posts,
        ]);
    }

    public function toggle(Request $request, Post $post): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $post);

        $user = $request->user();

        $saved = DB::transaction(function () use ($user, $post): bool {
            $existing = SavedPost::where('user_id', $user->id)
                ->where('post_id', $post->id)
                ->first();

            if ($existing) {
                $existing->delete();

                return false;
            }

            SavedPost::create([
                'user_id' => $user->id,
                'post_id' => $post->id,
            ]);

            return true;
        });

        if ($request->wantsJson()) {
            return response()->json(['saved' => $saved]);
        }

        return back();
    }
}
