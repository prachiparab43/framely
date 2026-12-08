<?php

namespace App\Http\Controllers;

use App\Models\FollowRequest;
use App\Models\User;
use App\Services\FollowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FollowController extends Controller
{
    public function __construct(private readonly FollowService $followService) {}

    public function toggle(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $result = $this->followService->toggleFollow($request->user(), $user);

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        $message = match ($result['status']) {
            'following' => "You are now following @{$user->username}.",
            'requested' => "Follow request sent to @{$user->username}.",
            'cancelled' => "Follow request cancelled.",
            default => "Unfollowed @{$user->username}.",
        };

        return back()->with('status', $message);
    }

    public function accept(Request $request, FollowRequest $followRequest): JsonResponse|RedirectResponse
    {
        $this->followService->acceptRequest($request->user(), $followRequest);

        if ($request->wantsJson()) {
            return response()->json(['status' => 'accepted']);
        }

        return back()->with('status', 'Follow request accepted.');
    }

    public function decline(Request $request, FollowRequest $followRequest): JsonResponse|RedirectResponse
    {
        $this->followService->declineRequest($request->user(), $followRequest);

        if ($request->wantsJson()) {
            return response()->json(['status' => 'declined']);
        }

        return back()->with('status', 'Follow request declined.');
    }
}
