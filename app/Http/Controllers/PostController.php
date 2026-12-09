<?php

namespace App\Http\Controllers;

use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Jobs\GeneratePostThumbnailsJob;
use App\Models\Post;
use App\Models\PostMedia;
use App\Services\HashtagService;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class PostController extends Controller
{
    public function __construct(
        private readonly MediaService $mediaService,
        private readonly HashtagService $hashtagService
    ) {}

    public function create(Request $request): View
    {
        Gate::authorize('create', Post::class);

        return view('posts.create');
    }

    public function store(StorePostRequest $request): RedirectResponse
    {
        Gate::authorize('create', Post::class);

        $user = $request->user();
        $storedFiles = [];

        try {
            foreach ($request->file('media', []) as $index => $file) {
                $storedFiles[] = $this->mediaService->storePostMedia($file, "media.{$index}");
            }

            $post = DB::transaction(function () use ($request, $user, $storedFiles): Post {
                $post = Post::create([
                    'user_id' => $user->id,
                    'caption' => $request->validated('caption'),
                    'location' => $request->validated('location'),
                    'comments_disabled' => (bool) $request->validated('comments_disabled'),
                ]);

                foreach ($storedFiles as $order => $mediaData) {
                    PostMedia::create([
                        'post_id' => $post->id,
                        'media_type' => $mediaData['media_type'],
                        'file_path' => $mediaData['file_path'],
                        'mime_type' => $mediaData['mime_type'],
                        'file_size' => $mediaData['file_size'],
                        'width' => $mediaData['width'],
                        'height' => $mediaData['height'],
                        'sort_order' => $order,
                    ]);
                }

                $this->hashtagService->syncForPost($post, $post->caption);

                $user->profile()->firstOrCreate(['user_id' => $user->id]);
                $user->profile()->increment('posts_count');

                return $post;
            });
        } catch (Throwable $e) {
            foreach ($storedFiles as $mediaData) {
                $this->mediaService->deletePrivateFile($mediaData['file_path']);
            }
            throw $e;
        }

        GeneratePostThumbnailsJob::dispatch($post->id);

        return redirect()
            ->route('posts.show', $post)
            ->with('status', 'Post published successfully.');
    }

    public function show(Request $request, Post $post): View
    {
        $post->load([
            'user.profile',
            'media',
            'hashtags',
            'topLevelComments.user.profile',
            'topLevelComments.replies.user.profile',
        ]);

        Gate::authorize('view', $post);

        $viewer = $request->user();
        $post->loadExists([
            'likes as is_liked_by_auth' => fn ($q) => $q->where('user_id', $viewer->id),
            'savedByUsers as is_saved_by_auth' => fn ($q) => $q->where('user_id', $viewer->id),
        ]);

        return view('posts.show', [
            'post' => $post,
        ]);
    }

    public function edit(Request $request, Post $post): View
    {
        Gate::authorize('update', $post);

        $post->load('media');

        return view('posts.edit', [
            'post' => $post,
        ]);
    }

    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        Gate::authorize('update', $post);

        DB::transaction(function () use ($request, $post): void {
            $post->update([
                'caption' => $request->validated('caption'),
                'location' => $request->validated('location'),
                'comments_disabled' => (bool) $request->validated('comments_disabled'),
            ]);

            $this->hashtagService->syncForPost($post, $post->caption);
        });

        return redirect()
            ->route('posts.show', $post)
            ->with('status', 'Post updated successfully.');
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('delete', $post);

        $mediaFiles = $post->media()->get(['file_path', 'thumbnail_path']);
        $user = $request->user();

        DB::transaction(function () use ($post, $user): void {
            $this->hashtagService->detachBeforeDelete($post);
            $post->delete();

            $user->profile()
                ->where('posts_count', '>', 0)
                ->decrement('posts_count');
        });

        foreach ($mediaFiles as $media) {
            $this->mediaService->deletePrivateFile($media->file_path);
            $this->mediaService->deletePrivateFile($media->thumbnail_path);
        }

        return redirect()
            ->route('profile.show', $user)
            ->with('status', 'Post deleted.');
    }
}
