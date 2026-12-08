<?php

namespace App\Http\Controllers;

use App\Http\Requests\Post\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Post;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function __construct(private readonly NotificationService $notificationService) {}

    public function store(StoreCommentRequest $request, Post $post): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', [Comment::class, $post]);

        $user = $request->user();

        $comment = DB::transaction(function () use ($request, $post, $user): Comment {
            $comment = Comment::create([
                'post_id' => $post->id,
                'user_id' => $user->id,
                'parent_id' => $request->validated('parent_id'),
                'body' => $request->validated('body'),
            ]);

            Post::where('id', $post->id)->increment('comments_count');

            if ($comment->parent_id) {
                $parent = Comment::with('user')->find($comment->parent_id);
                if ($parent && $parent->user) {
                    $this->notificationService->record(
                        $parent->user,
                        $user,
                        'comment_reply',
                        $post,
                        ['excerpt' => $comment->body]
                    );
                }
            } else {
                $this->notificationService->record(
                    $post->user,
                    $user,
                    'post_comment',
                    $post,
                    ['excerpt' => $comment->body]
                );
            }

            return $comment->load('user.profile');
        });

        if ($request->wantsJson()) {
            $html = view('partials.comment-item', [
                'comment' => $comment,
                'isReply' => $comment->parent_id !== null,
            ])->render();

            return response()->json([
                'comment_id' => $comment->id,
                'parent_id' => $comment->parent_id,
                'comments_count' => (int) $post->fresh()->comments_count,
                'html' => $html,
            ], 201);
        }

        return back()->with('status', 'Comment added.');
    }

    public function destroy(Request $request, Comment $comment): JsonResponse|RedirectResponse
    {
        $comment->load('post');
        Gate::authorize('delete', $comment);

        $post = $comment->post;

        DB::transaction(function () use ($comment, $post): void {
            $repliesCount = $comment->replies()->count();
            $totalRemoved = 1 + $repliesCount;

            $comment->delete();

            $newCount = max(0, ((int) $post->comments_count) - $totalRemoved);
            $post->update(['comments_count' => $newCount]);
        });

        if ($request->wantsJson()) {
            return response()->json([
                'deleted' => true,
                'comments_count' => (int) $post->fresh()->comments_count,
            ]);
        }

        return back()->with('status', 'Comment deleted.');
    }
}
