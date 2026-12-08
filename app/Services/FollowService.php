<?php

namespace App\Services;

use App\Models\Follow;
use App\Models\FollowRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FollowService
{
    public function __construct(private readonly NotificationService $notificationService) {}

    /**
     * Toggle follow / follow-request state between $actor and $target.
     *
     * @return array{status: string, followers_count: int}
     */
    public function toggleFollow(User $actor, User $target): array
    {
        if ($actor->id === $target->id) {
            throw ValidationException::withMessages([
                'user' => 'You cannot follow your own account.',
            ]);
        }

        if ($actor->hasBlocked($target) || $actor->isBlockedBy($target)) {
            throw new AuthorizationException('You cannot follow this user.');
        }

        return DB::transaction(function () use ($actor, $target): array {
            $actorProfile = $actor->profile()->firstOrCreate(['user_id' => $actor->id]);
            $targetProfile = $target->profile()->firstOrCreate(['user_id' => $target->id]);

            $existingFollow = Follow::where('follower_id', $actor->id)
                ->where('following_id', $target->id)
                ->first();

            if ($existingFollow) {
                $existingFollow->delete();

                $actorProfile->where('id', $actorProfile->id)->where('following_count', '>', 0)->decrement('following_count');
                $targetProfile->where('id', $targetProfile->id)->where('followers_count', '>', 0)->decrement('followers_count');

                return [
                    'status' => 'unfollowed',
                    'followers_count' => (int) $targetProfile->fresh()->followers_count,
                ];
            }

            $existingRequest = FollowRequest::where('requester_id', $actor->id)
                ->where('target_id', $target->id)
                ->where('status', 'pending')
                ->first();

            if ($existingRequest) {
                $existingRequest->delete();

                return [
                    'status' => 'cancelled',
                    'followers_count' => (int) $targetProfile->followers_count,
                ];
            }

            if ($targetProfile->is_private) {
                $followRequest = FollowRequest::updateOrCreate(
                    ['requester_id' => $actor->id, 'target_id' => $target->id],
                    ['status' => 'pending', 'responded_at' => null]
                );

                $this->notificationService->record(
                    $target,
                    $actor,
                    'follow_request',
                    $followRequest,
                    ['excerpt' => 'requested to follow you']
                );

                return [
                    'status' => 'requested',
                    'followers_count' => (int) $targetProfile->followers_count,
                ];
            }

            Follow::create([
                'follower_id' => $actor->id,
                'following_id' => $target->id,
            ]);

            $actorProfile->increment('following_count');
            $targetProfile->increment('followers_count');

            $this->notificationService->record(
                $target,
                $actor,
                'new_follower',
                $actor,
                ['excerpt' => 'started following you']
            );

            return [
                'status' => 'following',
                'followers_count' => (int) $targetProfile->fresh()->followers_count,
            ];
        });
    }

    public function acceptRequest(User $target, FollowRequest $followRequest): void
    {
        if ($followRequest->target_id !== $target->id) {
            throw new AuthorizationException('You are not authorized to accept this follow request.');
        }

        if ($followRequest->status !== 'pending') {
            return;
        }

        DB::transaction(function () use ($target, $followRequest): void {
            $requester = $followRequest->requester;

            $requesterProfile = $requester->profile()->firstOrCreate(['user_id' => $requester->id]);
            $targetProfile = $target->profile()->firstOrCreate(['user_id' => $target->id]);

            $follow = Follow::firstOrCreate([
                'follower_id' => $requester->id,
                'following_id' => $target->id,
            ]);

            if ($follow->wasRecentlyCreated) {
                $requesterProfile->increment('following_count');
                $targetProfile->increment('followers_count');
            }

            $followRequest->update([
                'status' => 'accepted',
                'responded_at' => now(),
            ]);

            $this->notificationService->record(
                $requester,
                $target,
                'follow_accepted',
                $target,
                ['excerpt' => 'accepted your follow request']
            );
        });
    }

    public function declineRequest(User $target, FollowRequest $followRequest): void
    {
        if ($followRequest->target_id !== $target->id) {
            throw new AuthorizationException('You are not authorized to decline this follow request.');
        }

        $followRequest->delete();
    }
}
