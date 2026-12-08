<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\SavedPost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SavedPostController extends Controller
{
    public function index(Request $request): View
    {
        $posts = $request->user()
            ->savedPosts()
            ->visible()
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
