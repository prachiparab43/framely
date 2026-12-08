<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function view(User $viewer, Post $post): bool
    {
        $author = $post->user;

        if ($viewer->id === $author->id) {
            return true;
        }

        if ($post->is_archived) {
            return false;
        }

        if ($viewer->hasBlocked($author) || $viewer->isBlockedBy($author)) {
            return false;
        }

        if ($author->profile && $author->profile->is_private) {
            return $viewer->isFollowing($author);
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasVerifiedEmail();
    }

    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }
}
