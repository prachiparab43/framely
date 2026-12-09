<?php

namespace App\Http\Controllers;

use App\Http\Requests\Story\StoreStoryRequest;
use App\Models\Story;
use App\Models\User;
use App\Services\MediaService;
use App\Services\StoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StoryController extends Controller
{
    public function __construct(
        private readonly MediaService $mediaService,
        private readonly StoryService $storyService
    ) {}

    public function create(): View
    {
        return view('stories.create');
    }

    public function store(StoreStoryRequest $request): RedirectResponse
    {
        $media = $this->mediaService->storeStoryMedia($request->file('media'), 'media');

        Story::create([
            'user_id' => $request->user()->id,
            'media_path' => $media['file_path'],
            'media_type' => $media['media_type'],
            'mime_type' => $media['mime_type'],
            'caption' => $request->validated('caption'),
            'expires_at' => now()->addHours(24),
        ]);

        return redirect()
            ->route('home')
            ->with('status', 'Story shared for 24 hours.');
    }

    public function show(Request $request, User $user): View|RedirectResponse
    {
        $viewer = $request->user();
        $profile = $user->profile()->firstOrCreate(['user_id' => $user->id]);

        Gate::authorize('viewPosts', $profile);

        $stories = $this->storyService->activeStoriesForAuthor($viewer, $user);

        if ($stories->isEmpty()) {
            return redirect()
                ->route('home')
                ->with('status', "@{$user->username} has no active stories right now.");
        }

        return view('stories.show', [
            'author' => $user->load('profile'),
            'stories' => $stories,
            'isOwner' => $viewer->id === $user->id,
        ]);
    }

    public function recordView(Request $request, Story $story): JsonResponse
    {
        $story->load('user.profile');
        Gate::authorize('view', $story);

        $result = $this->storyService->recordView($request->user(), $story);

        return response()->json($result);
    }

    public function destroy(Request $request, Story $story): RedirectResponse
    {
        Gate::authorize('delete', $story);

        $path = $story->media_path;
        $story->delete();
        $this->mediaService->deletePrivateFile($path);

        return redirect()
            ->route('home')
            ->with('status', 'Story deleted.');
    }
}
