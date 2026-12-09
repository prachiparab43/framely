@extends('layouts.app')

@section('title', 'Notifications — Framely')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-0">Notifications</h1>
        <p class="text-muted small mb-0">Stay updated on likes, comments, followers, and requests.</p>
    </div>

    @if($unreadCount > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}" class="js-mark-all-read-form">
            @csrf
            <button type="submit" class="btn btn-outline-info btn-sm">
                <i class="bi bi-check2-all me-1"></i>Mark all as read
            </button>
        </form>
    @endif
</div>

@if($pendingRequests->isNotEmpty())
    <div class="framely-card p-4 mb-4 framely-reveal" data-reveal>
        <h2 class="h6 fw-bold mb-3">Pending Follow Requests ({{ $pendingRequests->count() }})</h2>
        <div class="d-flex flex-column gap-2">
            @foreach($pendingRequests as $req)
                <div class="d-flex align-items-center justify-content-between gap-2 p-2 rounded-3" style="background: rgba(255, 255, 255, 0.04); border: 1px solid rgba(255, 255, 255, 0.08);">
                    <a href="{{ route('profile.show', $req->requester) }}" class="d-flex align-items-center gap-2 text-decoration-none text-reset">
                        @if($req->requester->profile?->avatar_path)
                            <img src="{{ asset('storage/' . $req->requester->profile->avatar_path) }}" alt="{{ $req->requester->name }}" class="rounded-circle object-fit-cover border" style="width: 36px; height: 36px;">
                        @else
                            <span class="framely-avatar-fallback" style="width: 36px; height: 36px; font-size: 0.85rem;">{{ strtoupper(substr($req->requester->name, 0, 1)) }}</span>
                        @endif
                        <div class="small">
                            <span class="fw-semibold">{{ '@' . $req->requester->username }}</span>
                            <span class="text-muted ms-1">wants to follow you</span>
                        </div>
                    </a>
                    <div class="d-flex gap-2">
                        <form method="POST" action="{{ route('follow-requests.accept', $req) }}">
                            @csrf
                            <button type="submit" class="btn btn-framely btn-sm">Confirm</button>
                        </form>
                        <form method="POST" action="{{ route('follow-requests.decline', $req) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-light btn-sm opacity-75">Decline</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

<div class="framely-card overflow-hidden framely-reveal" data-reveal>
    @forelse($notifications as $notification)
        @php
            $isUnread = $notification->read_at === null;
            $actor = $notification->actor;
            $targetUrl = match (true) {
                $notification->notifiable instanceof \App\Models\Post => route('posts.show', $notification->notifiable),
                $actor !== null => route('profile.show', $actor),
                default => route('notifications.index'),
            };
            $label = match ($notification->type) {
                'post_like' => 'liked your post.',
                'post_comment' => 'commented on your post: "' . \Illuminate\Support\Str::limit($notification->data['excerpt'] ?? '', 60) . '"',
                'comment_reply' => 'replied to your comment: "' . \Illuminate\Support\Str::limit($notification->data['excerpt'] ?? '', 60) . '"',
                'new_follower' => 'started following you.',
                'follow_request' => 'requested to follow you.',
                'follow_accepted' => 'accepted your follow request.',
                default => $notification->data['excerpt'] ?? 'interacted with you.',
            };
        @endphp

        <div
            class="d-flex align-items-center justify-content-between gap-3 p-3 border-bottom js-notification-item {{ $isUnread ? 'bg-primary-subtle bg-opacity-25' : '' }}"
            data-notification-id="{{ $notification->id }}"
        >
            <div class="d-flex align-items-center gap-3 overflow-hidden">
                <a href="{{ $actor ? route('profile.show', $actor) : '#' }}" class="flex-shrink-0 text-decoration-none">
                    @if($actor?->profile?->avatar_path)
                        <img src="{{ asset('storage/' . $actor->profile->avatar_path) }}" alt="{{ $actor->name }}" class="rounded-circle object-fit-cover border" style="width: 40px; height: 40px;">
                    @else
                        <span class="framely-avatar-fallback" style="width: 40px; height: 40px;">{{ strtoupper(substr($actor?->name ?? 'F', 0, 1)) }}</span>
                    @endif
                </a>
                <div class="small overflow-hidden">
                    <div>
                        <a href="{{ $targetUrl }}" class="text-reset text-decoration-none">
                            <span class="fw-semibold">{{ $actor ? '@' . $actor->username : 'Someone' }}</span>
                            <span>{{ $label }}</span>
                        </a>
                    </div>
                    <div class="text-muted" style="font-size: 0.75rem;">{{ $notification->created_at->diffForHumans() }}</div>
                </div>
            </div>

            <div class="flex-shrink-0">
                @if($isUnread)
                    <button
                        type="button"
                        class="btn btn-sm btn-outline-info js-mark-notification-read"
                        data-url="{{ route('notifications.read', $notification) }}"
                    >
                        Mark read
                    </button>
                @else
                    <span class="badge bg-secondary bg-opacity-25 text-muted border fw-normal">Read</span>
                @endif
            </div>
        </div>
    @empty
        <div class="p-5 text-center">
            <div class="fs-1 text-muted mb-2"><i class="bi bi-bell"></i></div>
            <h2 class="h5 fw-bold mb-1">No notifications yet</h2>
            <p class="text-muted small mb-0">When someone likes, comments, or follows you, it will show up here.</p>
        </div>
    @endforelse
</div>

@if($notifications->hasPages())
    <div class="mt-4">
        {{ $notifications->links() }}
    </div>
@endif
@endsection
