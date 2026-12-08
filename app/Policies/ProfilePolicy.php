<?php

namespace App\Policies;

use App\Models\Profile;
use App\Models\User;

class ProfilePolicy
{
    public function view(User $viewer, Profile $profile): bool
    {
        $owner = $profile->user;

        if ($viewer->hasBlocked($owner) || $viewer->isBlockedBy($owner)) {
            return false;
        }

        return true;
    }

    public function viewPosts(User $viewer, Profile $profile): bool
    {
        $owner = $profile->user;

        if ($viewer->id === $owner->id) {
            return true;
        }

        if ($viewer->hasBlocked($owner) || $viewer->isBlockedBy($owner)) {
            return false;
        }

        if (! $profile->is_private) {
            return true;
        }

        return $viewer->isFollowing($owner);
    }

    public function update(User $viewer, Profile $profile): bool
    {
        return $viewer->id === $profile->user_id;
    }
}
