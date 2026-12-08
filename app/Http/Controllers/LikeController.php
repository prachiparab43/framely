<?php

namespace App\Http\Controllers;

use App\Models\Like;
use App\Models\Post;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class LikeController extends Controller
{
    public function __construct(private readonly NotificationService $notificationService) {}

    public function toggle(Request $request, Post $post): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $post);

        $user = $request->user();

        $result = DB::transaction(function () use ($user, $post): array {
            $existing = Like::where('user_id', $user->id)
                ->where('post_id', $post->id)
                ->first();

            if ($existing) {
                $existing->delete();
                Post::where('id', $post->id)->where('likes_count', '>', 0)->decrement('likes_count');

                return [
                    'liked' => false,
                    'likes_count' => (int) $post->fresh()->likes_count,
                ];
            }

            Like::create([
                'user_id' => $user->id,
                'post_id' => $post->id,
            ]);
            Post::where('id', $post->id)->increment('likes_count');

            $this->notificationService->record(
                $post->user,
                $user,
                'post_like',
                $post,
                ['excerpt' => 'liked your post']
            );

            return [
                'liked' => true,
                'likes_count' => (int) $post->fresh()->likes_count,
            ];
        });

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return back();
    }
}
