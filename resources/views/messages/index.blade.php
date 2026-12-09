@extends('layouts.app')

@section('title', 'Messages — Framely')

@section('content')
<div class="framely-card overflow-hidden framely-reveal" data-reveal>
    <div class="row g-0" style="min-height: 540px;">
        {{-- Left Conversations List --}}
        <div class="col-md-5 col-lg-4 border-end d-flex flex-column">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h1 class="h5 fw-bold mb-0">Messages</h1>
                <button type="button" class="btn btn-sm btn-framely" data-bs-toggle="modal" data-bs-target="#newChatModal">
                    <i class="bi bi-pencil-square"></i> New
                </button>
            </div>

            <div class="list-group list-group-flush flex-grow-1 overflow-auto">
                @forelse($conversations as $conv)
                    @php
                        $peer = $conv->participants->firstWhere('id', '!=', auth()->id());
                        $isActive = $activeConversation && $activeConversation->id === $conv->id;
                    @endphp
                    @if($peer)
                        <a
                            href="{{ route('messages.show', $conv) }}"
                            class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-3 {{ $isActive ? 'active border-0' : '' }}"
                            style="{{ $isActive ? 'background: linear-gradient(135deg, rgba(124, 58, 237, 0.38), rgba(6, 182, 212, 0.28)); color: #fff;' : '' }}"
                        >
                            @if($peer->profile?->avatar_path)
                                <img src="{{ asset('storage/' . $peer->profile->avatar_path) }}" alt="{{ $peer->name }}" class="rounded-circle object-fit-cover border flex-shrink-0" style="width: 40px; height: 40px;">
                            @else
                                <span class="framely-avatar-fallback flex-shrink-0" style="width: 40px; height: 40px;">{{ strtoupper(substr($peer->name, 0, 1)) }}</span>
                            @endif

                            <div class="overflow-hidden flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-semibold small text-truncate">{{ '@' . $peer->username }}</span>
                                    @if(($conv->unread_count ?? 0) > 0 && ! $isActive)
                                        <span class="badge bg-primary rounded-pill">{{ $conv->unread_count }}</span>
                                    @endif
                                </div>
                                <div class="text-truncate {{ $isActive ? 'text-white-50' : 'text-muted' }}" style="font-size: 0.78rem;">
                                    {{ $conv->latestMessage?->body ?? 'Start chatting...' }}
                                </div>
                            </div>
                        </a>
                    @endif
                @empty
                    <div class="p-4 text-center text-muted small">
                        No conversations yet. Click <strong>New</strong> to start messaging.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Right Active Thread --}}
        <div class="col-md-7 col-lg-8 d-flex flex-column">
            @if($activeConversation && $otherParticipant)
                <div class="p-3 border-bottom d-flex align-items-center justify-content-between" style="background: rgba(10, 15, 32, 0.45);">
                    <a href="{{ route('profile.show', $otherParticipant) }}" class="d-flex align-items-center gap-2 text-decoration-none text-reset">
                        @if($otherParticipant->profile?->avatar_path)
                            <img src="{{ asset('storage/' . $otherParticipant->profile->avatar_path) }}" alt="{{ $otherParticipant->name }}" class="rounded-circle object-fit-cover border" style="width: 36px; height: 36px;">
                        @else
                            <span class="framely-avatar-fallback" style="width: 36px; height: 36px; font-size: 0.85rem;">{{ strtoupper(substr($otherParticipant->name, 0, 1)) }}</span>
                        @endif
                        <div>
                            <div class="fw-semibold small lh-sm">{{ '@' . $otherParticipant->username }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $otherParticipant->name }}</div>
                        </div>
                    </a>
                    <a href="{{ route('profile.show', $otherParticipant) }}" class="btn btn-sm btn-outline-light opacity-75">Profile</a>
                </div>

                <div
                    id="chat-messages-box"
                    class="flex-grow-1 p-3 overflow-auto d-flex flex-column gap-2"
                    style="max-height: 420px; min-height: 360px; background: rgba(5, 8, 18, 0.42);"
                    data-poll-url="{{ route('messages.poll', $activeConversation) }}"
                    data-last-id="{{ $messages->last()?->id ?? 0 }}"
                >
                    @forelse($messages as $msg)
                        @php $isMine = $msg->sender_id === auth()->id(); @endphp
                        <div class="d-flex flex-column {{ $isMine ? 'align-items-end' : 'align-items-start' }}" data-message-id="{{ $msg->id }}">
                            <div
                                class="px-3 py-2 rounded-3 small {{ $isMine ? 'text-white' : 'border text-reset' }}"
                                style="max-width: 75%; white-space: pre-wrap; {{ $isMine ? 'background: linear-gradient(135deg, #7c3aed, #2563eb);' : 'background: rgba(255, 255, 255, 0.06);' }}"
                            >{{ $msg->body }}</div>
                            <div class="text-muted mt-1" style="font-size: 0.7rem;">
                                {{ $msg->created_at->format('g:i A') }}
                                @if($isMine && $loop->last)
                                    <span id="last-sent-read-indicator" class="ms-1">
                                        {{ $msg->read_at ? '· Seen' : '' }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p id="no-messages-placeholder" class="text-muted small text-center my-auto">
                            Say hello to {{ '@' . $otherParticipant->username }}!
                        </p>
                    @endforelse
                </div>

                <form id="chat-send-form" method="POST" action="{{ route('messages.store', $activeConversation) }}" class="p-3 border-top" style="background: rgba(10, 15, 32, 0.45);">
                    @csrf
                    <div class="input-group">
                        <input
                            id="chat-message-input"
                            type="text"
                            name="body"
                            maxlength="2000"
                            class="form-control @error('body') is-invalid @enderror"
                            placeholder="Write a message..."
                            autocomplete="off"
                            required
                        >
                        <button type="submit" class="btn btn-framely px-4">Send</button>
                    </div>
                </form>
            @else
                <div class="m-auto p-5 text-center">
                    <div class="fs-1 text-muted mb-2"><i class="bi bi-chat-dots"></i></div>
                    <h2 class="h5 fw-bold mb-1">Your Direct Messages</h2>
                    <p class="text-muted small mb-3">Select a conversation or start a new one-to-one thread.</p>
                    <button type="button" class="btn btn-framely btn-sm" data-bs-toggle="modal" data-bs-target="#newChatModal">
                        Start New Message
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- New Conversation Modal --}}
<div class="modal fade" id="newChatModal" tabindex="-1" aria-labelledby="newChatModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h6 fw-bold" id="newChatModalLabel">New Message</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @forelse($messageableUsers as $target)
                    <form method="POST" action="{{ route('messages.start', $target) }}" class="border-bottom py-2">
                        @csrf
                        <button type="submit" class="btn btn-link text-decoration-none text-reset w-100 d-flex align-items-center justify-content-between p-1">
                            <span class="d-flex align-items-center gap-2">
                                <span class="framely-avatar-fallback" style="width: 34px; height: 34px; font-size: 0.85rem;">{{ strtoupper(substr($target->name, 0, 1)) }}</span>
                                <span class="text-start">
                                    <span class="d-block fw-semibold small">{{ '@' . $target->username }}</span>
                                    <span class="d-block text-muted" style="font-size: 0.75rem;">{{ $target->name }}</span>
                                </span>
                            </span>
                            <span class="badge bg-info bg-opacity-25 text-info">Chat</span>
                        </button>
                    </form>
                @empty
                    <p class="text-muted small mb-0">No available users to message.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
