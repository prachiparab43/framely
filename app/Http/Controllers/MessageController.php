<?php

namespace App\Http\Controllers;

use App\Http\Requests\Message\StoreMessageRequest;
use App\Models\Conversation;
use App\Models\User;
use App\Services\FeedService;
use App\Services\MessagingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function __construct(
        private readonly MessagingService $messagingService,
        private readonly FeedService $feedService
    ) {}

    public function index(Request $request, ?Conversation $conversation = null): View
    {
        $user = $request->user();
        $conversations = $this->messagingService->listConversationsFor($user);

        $activeConversation = $conversation;
        if ($activeConversation) {
            Gate::authorize('view', $activeConversation);
        } elseif ($conversations->isNotEmpty()) {
            $activeConversation = $conversations->first();
        }

        $messages = collect();
        $otherParticipant = null;

        if ($activeConversation) {
            $this->messagingService->markConversationRead($user, $activeConversation);
            $activeConversation->load('participants.profile');
            $otherParticipant = $activeConversation->participants->firstWhere('id', '!=', $user->id);
            $messages = $activeConversation->messages()->with('sender.profile')->latest('id')->limit(60)->get()->reverse()->values();
        }

        $blockedIds = $this->feedService->allBlockedIdsFor($user);
        $followingIds = $user->following()->pluck('users.id')->all();
        $followerIds = $user->followers()->pluck('users.id')->all();
        $allowedPrivateIds = array_values(array_unique(array_merge($followingIds, $followerIds)));

        $messageableUsers = User::query()
            ->where('id', '!=', $user->id)
            ->whereNotNull('email_verified_at')
            ->when($blockedIds !== [], fn ($q) => $q->whereNotIn('id', $blockedIds))
            ->where(function ($query) use ($allowedPrivateIds) {
                $query->whereDoesntHave('profile')
                    ->orWhereHas('profile', fn ($q) => $q->where('is_private', false))
                    ->orWhereIn('id', $allowedPrivateIds);
            })
            ->orderBy('username')
            ->limit(30)
            ->get();

        return view('messages.index', [
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'otherParticipant' => $otherParticipant,
            'messages' => $messages,
            'messageableUsers' => $messageableUsers,
        ]);
    }

    public function startWithUser(Request $request, User $user): RedirectResponse
    {
        $conversation = $this->messagingService->findOrCreateDirectConversation($request->user(), $user);

        return redirect()->route('messages.show', $conversation);
    }

    public function store(StoreMessageRequest $request, Conversation $conversation): JsonResponse|RedirectResponse
    {
        Gate::authorize('sendMessage', $conversation);

        $message = $this->messagingService->sendMessage(
            $request->user(),
            $conversation,
            $request->validated('body')
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message' => [
                    'id' => $message->id,
                    'sender_id' => $message->sender_id,
                    'body' => $message->body,
                    'time' => $message->created_at->format('g:i A'),
                    'is_mine' => true,
                    'is_read' => false,
                ],
            ], 201);
        }

        return redirect()->route('messages.show', $conversation);
    }

    public function poll(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);

        $viewer = $request->user();
        $afterId = max(0, (int) $request->query('after_id', 0));

        $this->messagingService->markConversationRead($viewer, $conversation);

        $newMessages = $conversation->messages()
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->get()
            ->map(fn ($msg) => [
                'id' => $msg->id,
                'sender_id' => $msg->sender_id,
                'body' => $msg->body,
                'time' => $msg->created_at->format('g:i A'),
                'is_mine' => $msg->sender_id === $viewer->id,
                'is_read' => $msg->read_at !== null,
            ])
            ->values();

        $lastSent = $conversation->messages()
            ->where('sender_id', $viewer->id)
            ->latest('id')
            ->first();

        return response()->json([
            'messages' => $newMessages,
            'last_sent_read' => $lastSent?->read_at !== null,
            'last_sent_id' => $lastSent?->id,
        ]);
    }
}
