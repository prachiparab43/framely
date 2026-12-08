<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        if (! $conversation->participants()->where('users.id', $user->id)->exists()) {
            return false;
        }

        $other = $conversation->participants()->where('users.id', '!=', $user->id)->first();
        if ($other && ($user->hasBlocked($other) || $user->isBlockedBy($other))) {
            return false;
        }

        return true;
    }

    public function sendMessage(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }
}
