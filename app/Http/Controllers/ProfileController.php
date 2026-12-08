<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\Profile;
use App\Models\User;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly MediaService $mediaService) {}

    public function show(Request $request, User $user): View
    {
        $viewer = $request->user();
        $profile = $user->profile()->firstOrCreate(['user_id' => $user->id]);

        Gate::authorize('view', $profile);

        $canViewPosts = Gate::allows('viewPosts', $profile);
        $isOwnProfile = $viewer->id === $user->id;
        $isFollowing = ! $isOwnProfile && $viewer->isFollowing($user);
        $hasPendingRequest = ! $isOwnProfile && ! $isFollowing && $viewer->hasPendingFollowRequestTo($user);

        $posts = $canViewPosts
            ? $user->posts()
                ->visible()
                ->with(['media'])
                ->latest()
                ->paginate(12)
            : null;

        $pendingRequests = $isOwnProfile
            ? $user->receivedFollowRequests()
                ->where('status', 'pending')
                ->with('requester.profile')
                ->latest()
                ->get()
            : collect();

        $followersList = $canViewPosts
            ? $user->followers()->with('profile')->limit(50)->get()
            : collect();

        $followingList = $canViewPosts
            ? $user->following()->with('profile')->limit(50)->get()
            : collect();

        return view('profile.show', [
            'profileUser' => $user,
            'profile' => $profile,
            'canViewPosts' => $canViewPosts,
            'isOwnProfile' => $isOwnProfile,
            'isFollowing' => $isFollowing,
            'hasPendingRequest' => $hasPendingRequest,
            'posts' => $posts,
            'pendingRequests' => $pendingRequests,
            'followersList' => $followersList,
            'followingList' => $followingList,
        ]);
    }

    public function edit(Request $request): View
    {
        $user = $request->user();
        $profile = $user->profile()->firstOrCreate(['user_id' => $user->id]);

        Gate::authorize('update', $profile);

        return view('profile.edit', [
            'user' => $user,
            'profile' => $profile,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $profile = $user->profile()->firstOrCreate(['user_id' => $user->id]);

        Gate::authorize('update', $profile);

        $avatarPath = $profile->avatar_path;
        if ($request->hasFile('avatar')) {
            $avatarPath = $this->mediaService->storeAvatar(
                $request->file('avatar'),
                $profile->avatar_path
            );
        }

        DB::transaction(function () use ($request, $user, $profile, $avatarPath): void {
            $user->update([
                'name' => $request->validated('name'),
                'username' => $request->validated('username'),
            ]);

            $profile->update([
                'bio' => $request->validated('bio'),
                'website' => $request->validated('website'),
                'is_private' => (bool) $request->validated('is_private'),
                'avatar_path' => $avatarPath,
            ]);
        });

        return redirect()
            ->route('profile.show', $user->fresh())
            ->with('status', 'Profile updated successfully.');
    }

    public function destroyAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();
        $profile = $user->profile()->firstOrCreate(['user_id' => $user->id]);

        Gate::authorize('update', $profile);

        $this->mediaService->deletePublicFile($profile->avatar_path);
        $profile->update(['avatar_path' => null]);

        return back()->with('status', 'Profile photo removed.');
    }
}
