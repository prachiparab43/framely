<?php

namespace App\Services;

use App\Models\Block;
use App\Models\Comment;
use App\Models\Follow;
use App\Models\FollowRequest;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SafetyService
{
    public function blockUser(User $blocker, User $blocked): void
    {
        if ($blocker->id === $blocked->id) {
            throw ValidationException::withMessages([
                'user' => 'You cannot block your own account.',
            ]);
        }

        DB::transaction(function () use ($blocker, $blocked): void {
            Block::firstOrCreate([
                'blocker_id' => $blocker->id,
                'blocked_id' => $blocked->id,
            ]);

            $blockerProfile = $blocker->profile()->firstOrCreate(['user_id' => $blocker->id]);
            $blockedProfile = $blocked->profile()->firstOrCreate(['user_id' => $blocked->id]);

            // Remove follows in both directions and sync counters accurately
            $f1 = Follow::where('follower_id', $blocker->id)->where('following_id', $blocked->id)->first();
            if ($f1) {
                $f1->delete();
                $blockerProfile->where('id', $blockerProfile->id)->where('following_count', '>', 0)->decrement('following_count');
                $blockedProfile->where('id', $blockedProfile->id)->where('followers_count', '>', 0)->decrement('followers_count');
            }

            $f2 = Follow::where('follower_id', $blocked->id)->where('following_id', $blocker->id)->first();
            if ($f2) {
                $f2->delete();
                $blockedProfile->where('id', $blockedProfile->id)->where('following_count', '>', 0)->decrement('following_count');
                $blockerProfile->where('id', $blockerProfile->id)->where('followers_count', '>', 0)->decrement('followers_count');
            }

            FollowRequest::where(function ($q) use ($blocker, $blocked) {
                $q->where('requester_id', $blocker->id)->where('target_id', $blocked->id);
            })->orWhere(function ($q) use ($blocker, $blocked) {
                $q->where('requester_id', $blocked->id)->where('target_id', $blocker->id);
            })->delete();
        });
    }

    public function unblockUser(User $blocker, User $blocked): void
    {
        Block::where('blocker_id', $blocker->id)
            ->where('blocked_id', $blocked->id)
            ->delete();
    }

    public function submitReport(
        User $reporter,
        string $typeKey,
        int $id,
        string $reason,
        ?string $details = null
    ): Report {
        $modelClass = match ($typeKey) {
            'user' => User::class,
            'post' => Post::class,
            'comment' => Comment::class,
            default => throw ValidationException::withMessages(['reportable_type' => 'Invalid report target.']),
        };

        $target = match ($typeKey) {
            'user' => User::with('profile')->find($id),
            'post' => Post::with('user.profile')->find($id),
            'comment' => Comment::with('post.user.profile')->find($id),
        };

        $isAccessible = match ($typeKey) {
            'user' => $target instanceof User
                && $target->id !== $reporter->id
                && ! $reporter->hasBlocked($target)
                && ! $reporter->isBlockedBy($target),
            'post' => $target instanceof Post
                && $target->user_id !== $reporter->id
                && $reporter->can('view', $target),
            'comment' => $target instanceof Comment
                && $target->user_id !== $reporter->id
                && $target->post !== null
                && $reporter->can('view', $target->post),
        };

        // Return the same generic error for missing, self, blocked, or unauthorized targets to prevent ID enumeration.
        if (! $isAccessible) {
            throw ValidationException::withMessages([
                'reportable_id' => 'This item cannot be reported or is unavailable.',
            ]);
        }

        $alreadyPending = Report::query()
            ->where('reporter_id', $reporter->id)
            ->where('reportable_type', $modelClass)
            ->where('reportable_id', $target->id)
            ->where('status', 'pending')
            ->exists();

        if ($alreadyPending) {
            throw ValidationException::withMessages([
                'reportable_id' => 'You have already submitted a pending report for this item.',
            ]);
        }

        return Report::create([
            'reporter_id' => $reporter->id,
            'reportable_type' => $modelClass,
            'reportable_id' => $target->id,
            'reason' => $reason,
            'details' => $details,
            'status' => 'pending',
        ]);
    }

    public function deleteAccount(User $user, MediaService $mediaService): void
    {
        $publicAvatarPath = $user->profile?->avatar_path;
        $privatePathsToDelete = [];

        foreach ($user->posts()->with('media')->get() as $post) {
            foreach ($post->media as $media) {
                $privatePathsToDelete[] = $media->file_path;
                if ($media->thumbnail_path) {
                    $privatePathsToDelete[] = $media->thumbnail_path;
                }
            }
        }

        foreach ($user->stories as $story) {
            $privatePathsToDelete[] = $story->media_path;
        }

        DB::transaction(function () use ($user): void {
            // Adjust following/followers counts of connected accounts before cascade delete
            $followingIds = $user->following()->pluck('users.id')->all();
            $followerIds = $user->followers()->pluck('users.id')->all();

            if ($followingIds !== []) {
                DB::table('profiles')
                    ->whereIn('user_id', $followingIds)
                    ->where('followers_count', '>', 0)
                    ->decrement('followers_count');
            }

            if ($followerIds !== []) {
                DB::table('profiles')
                    ->whereIn('user_id', $followerIds)
                    ->where('following_count', '>', 0)
                    ->decrement('following_count');
            }

            $user->delete();
        });

        $mediaService->deletePublicFile($publicAvatarPath);

        foreach ($privatePathsToDelete as $path) {
            $mediaService->deletePrivateFile($path);
        }
    }
}
