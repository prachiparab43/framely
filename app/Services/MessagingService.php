<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MessagingService
{
    public function __construct(private readonly FeedService $feedService) {}

    /**
     * List conversations for $user ordered by most recent message.
     *
     * @return Collection<int, Conversation>
     */
    public function listConversationsFor(User $user): Collection
    {
        $blockedIds = $this->feedService->allBlockedIdsFor($user);

        return $user->conversations()
            ->when($blockedIds !== [], function ($query) use ($blockedIds, $user) {
                $query->whereDoesntHave('participants', function ($q) use ($blockedIds, $user) {
                    $q->where('users.id', '!=', $user->id)
                        ->whereIn('users.id', $blockedIds);
                });
            })
            ->with([
                'participants.profile',
                'latestMessage.sender',
            ])
            ->withCount([
                'messages as unread_count' => fn ($q) => $q
                    ->where('sender_id', '!=', $user->id)
                    ->whereNull('read_at'),
            ])
            ->orderByDesc('last_message_at')
            ->orderByDesc('conversations.id')
            ->get();
    }

    /**
     * Find or create a 1-to-1 conversation between two users.
     */
    public function findOrCreateDirectConversation(User $actor, User $target): Conversation
    {
        if ($actor->id === $target->id) {
            throw ValidationException::withMessages([
                'user' => 'You cannot start a conversation with yourself.',
            ]);
        }

        if ($actor->hasBlocked($target) || $actor->isBlockedBy($target)) {
            throw new AuthorizationException('You cannot message this user.');
        }

        $directKey = Conversation::directKeyFor($actor->id, $target->id);
        $target->loadMissing('profile');

        if ($target->profile?->is_private && ! $actor->isFollowing($target) && ! $target->isFollowing($actor)) {
            $existing = Conversation::where('direct_key', $directKey)->exists();
            if (! $existing) {
                throw new AuthorizationException('You cannot start a direct conversation with a private account you do not follow.');
            }
        }

        return DB::transaction(function () use ($actor, $target, $directKey): Conversation {
            $conversation = Conversation::firstOrCreate(
                ['direct_key' => $directKey],
                ['type' => 'direct', 'last_message_at' => now()]
            );

            $conversation->participants()->syncWithoutDetaching([$actor->id, $target->id]);

            return $conversation;
        });
    }

    public function markConversationRead(User $viewer, Conversation $conversation): void
    {
        DB::transaction(function () use ($viewer, $conversation): void {
            $conversation->messages()
                ->where('sender_id', '!=', $viewer->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            $conversation->participantRecords()
                ->where('user_id', $viewer->id)
                ->update(['last_read_at' => now()]);
        });
    }

    public function sendMessage(User $sender, Conversation $conversation, string $body): Message
    {
        return DB::transaction(function () use ($sender, $conversation, $body): Message {
            $message = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $sender->id,
                'body' => $body,
            ]);

            $conversation->update(['last_message_at' => now()]);

            return $message->load('sender.profile');
        });
    }
}
