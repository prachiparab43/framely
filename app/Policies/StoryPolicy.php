<?php

namespace App\Policies;

use App\Models\Story;
use App\Models\User;

class StoryPolicy
{
    public function view(User $viewer, Story $story): bool
    {
        if ($story->expires_at->isPast()) {
            return false;
        }

        $author = $story->user;
        if ($viewer->id === $author->id) {
            return true;
        }

        if ($viewer->hasBlocked($author) || $viewer->isBlockedBy($author)) {
            return false;
        }

        if ($author->profile && $author->profile->is_private) {
            return $viewer->isFollowing($author);
        }

        return true;
    }

    public function delete(User $user, Story $story): bool
    {
        return $user->id === $story->user_id;
    }
}
