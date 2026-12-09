@extends('layouts.app')

@section('title', $profileUser->name . ' (@' . $profileUser->username . ') — Framely')

@section('content')
<div class="framely-card p-4 p-md-5 mb-4 framely-reveal" data-reveal>
    <div class="row align-items-center g-4">
        <div class="col-auto">
            @if($profile->avatar_path)
                <div class="framely-story-ring d-inline-block">
                    <img
                        src="{{ asset('storage/' . $profile->avatar_path) }}"
                        alt="{{ $profileUser->name }}"
                        class="rounded-circle object-fit-cover border border-2 border-dark"
                        style="width: 112px; height: 112px;"
                    >
                </div>
            @else
                <span class="framely-avatar-fallback" style="width: 112px; height: 112px; font-size: 2.25rem;">
                    {{ strtoupper(substr($profileUser->name, 0, 1)) }}
                </span>
            @endif
        </div>

        <div class="col">
            <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                <h1 class="h4 fw-bold mb-0">{{ '@' . $profileUser->username }}</h1>

                @if($profile->is_private)
                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 rounded-pill">
                        <i class="bi bi-lock-fill me-1"></i>Private
                    </span>
                @endif

                @if($isOwnProfile)
                    <a href="{{ route('profile.edit') }}" class="btn btn-outline-light btn-sm fw-semibold opacity-75">
                        <i class="bi bi-pencil me-1"></i>Edit Profile
                    </a>
                    <a href="{{ route('saved.index') }}" class="btn btn-outline-light btn-sm fw-semibold opacity-75">
                        <i class="bi bi-bookmark me-1"></i>Saved
                    </a>
                @else
                    <button
                        type="button"
                        class="btn btn-sm px-3 js-follow-btn {{ ($isFollowing || $hasPendingRequest) ? 'btn-outline-secondary' : 'btn-framely' }}"
                        data-url="{{ route('follow.toggle', $profileUser) }}"
                    >
                        @if($isFollowing)
                            Following
                        @elseif($hasPendingRequest)
                            Requested
                        @else
                            Follow
                        @endif
                    </button>

                    <form method="POST" action="{{ route('messages.start', $profileUser) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-light btn-sm opacity-75">Message</button>
                    </form>

                    <div class="dropdown">
                        <button class="btn btn-outline-light btn-sm opacity-75" type="button" data-bs-toggle="dropdown" aria-label="More user actions">
                            <i class="bi bi-three-dots"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <button
                                    type="button"
                                    class="dropdown-item js-report-trigger"
                                    data-bs-toggle="modal"
                                    data-bs-target="#reportModal"
                                    data-report-type="user"
                                    data-report-id="{{ $profileUser->id }}"
                                >
                                    <i class="bi bi-flag me-2"></i>Report User
                                </button>
                            </li>
                            <li>
                                <form method="POST" action="{{ route('blocks.store', $profileUser) }}" data-confirm="Block {{ '@' . $profileUser->username }}?">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-slash-circle me-2"></i>Block User
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @endif
            </div>

            <div class="d-flex flex-wrap gap-4 mb-3 small">
                <div><span class="fw-bold text-white">{{ $profile->posts_count }}</span> <span class="text-muted">posts</span></div>
                <button type="button" class="btn btn-link p-0 text-decoration-none text-reset small" data-bs-toggle="modal" data-bs-target="#followersModal">
                    <span class="fw-bold text-white" data-followers-count>{{ $profile->followers_count }}</span> <span class="text-muted">followers</span>
                </button>
                <button type="button" class="btn btn-link p-0 text-decoration-none text-reset small" data-bs-toggle="modal" data-bs-target="#followingModal">
                    <span class="fw-bold text-white">{{ $profile->following_count }}</span> <span class="text-muted">following</span>
                </button>
            </div>

            <div class="fw-semibold">{{ $profileUser->name }}</div>
            @if($profile->bio)
                <p class="mb-1 text-muted small" style="white-space: pre-line;">{{ $profile->bio }}</p>
            @endif
            @if($profile->website)
                <a
                    href="{{ $profile->website }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="small text-info text-decoration-none fw-medium"
                >
                    <i class="bi bi-link-45deg"></i>{{ parse_url($profile->website, PHP_URL_HOST) ?? $profile->website }}
                </a>
            @endif
        </div>
    </div>
</div>

@if($isOwnProfile && $pendingRequests->isNotEmpty())
    <div class="framely-card p-4 mb-4 framely-reveal" data-reveal>
        <h2 class="h6 fw-bold mb-3">Pending Follow Requests ({{ $pendingRequests->count() }})</h2>
        <div class="d-flex flex-column gap-2">
            @foreach($pendingRequests as $req)
                <div class="d-flex align-items-center justify-content-between gap-2 p-2 bg-light rounded-3 border">
                    <a href="{{ route('profile.show', $req->requester) }}" class="d-flex align-items-center gap-2 text-decoration-none text-reset">
                        <span class="framely-avatar-fallback" style="width: 34px; height: 34px; font-size: 0.85rem;">
                            {{ strtoupper(substr($req->requester->name, 0, 1)) }}
                        </span>
                        <div class="small">
                            <span class="fw-semibold">{{ '@' . $req->requester->username }}</span>
                            <span class="text-muted ms-1">{{ $req->requester->name }}</span>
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

@if(! $canViewPosts)
    <div class="framely-card p-5 text-center framely-reveal" data-reveal>
        <div class="fs-1 text-info mb-2"><i class="bi bi-lock"></i></div>
        <h2 class="h5 fw-bold mb-1">This account is private</h2>
        <p class="text-muted small mb-0">Follow {{ '@' . $profileUser->username }} to see their photos and videos.</p>
    </div>
@elseif($posts && $posts->count() > 0)
    <div class="row g-3">
        @foreach($posts as $post)
            @php
                $firstMedia = $post->media->first();
            @endphp
            <div class="col-6 col-md-4">
                <a href="{{ route('posts.show', $post) }}" class="d-block framely-card framely-grid-tile overflow-hidden position-relative ratio ratio-1x1 text-decoration-none">
                    @if($post->media->count() > 1)
                        <span class="position-absolute top-0 end-0 m-2 badge bg-dark bg-opacity-75 z-1">
                            <i class="bi bi-layers"></i>
                        </span>
                    @endif
                    @if($firstMedia && $firstMedia->media_type === 'image')
                        <img
                            src="{{ asset('storage/' . ($firstMedia->thumbnail_path ?? $firstMedia->file_path)) }}"
                            alt="Post by {{ $profileUser->username }}"
                            class="w-100 h-100 object-fit-cover"
                            loading="lazy"
                            decoding="async"
                        >
                    @elseif($firstMedia)
                        <div class="d-flex align-items-center justify-content-center bg-dark text-white">
                            <i class="bi bi-play-circle fs-1"></i>
                        </div>
                    @else
                        <div class="p-3 d-flex align-items-center justify-content-center text-muted small text-center">
                            {{ \Illuminate\Support\Str::limit($post->caption, 80) }}
                        </div>
                    @endif
                </a>
            </div>
        @endforeach
    </div>

    <div class="mt-4">
        {{ $posts->links() }}
    </div>
@else
    <div class="framely-card p-5 text-center framely-reveal" data-reveal>
        <div class="fs-1 text-info mb-2"><i class="bi bi-camera"></i></div>
        <h2 class="h5 fw-bold mb-1">No posts yet</h2>
        <p class="text-muted small mb-0">
            @if($isOwnProfile)
                Share your first photo or video to showcase it on your profile.
            @else
                {{ '@' . $profileUser->username }} hasn't shared any posts yet.
            @endif
        </p>
    </div>
@endif

@if($canViewPosts)
    {{-- Followers Modal --}}
    <div class="modal fade" id="followersModal" tabindex="-1" aria-labelledby="followersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-bold" id="followersModalLabel">Followers</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @forelse($followersList as $follower)
                        <a href="{{ route('profile.show', $follower) }}" class="d-flex align-items-center gap-2 text-decoration-none text-reset py-2 border-bottom">
                            <span class="framely-avatar-fallback" style="width: 34px; height: 34px; font-size: 0.85rem;">{{ strtoupper(substr($follower->name, 0, 1)) }}</span>
                            <div>
                                <div class="fw-semibold small">{{ '@' . $follower->username }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ $follower->name }}</div>
                            </div>
                        </a>
                    @empty
                        <p class="text-muted small mb-0">No followers yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Following Modal --}}
    <div class="modal fade" id="followingModal" tabindex="-1" aria-labelledby="followingModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-bold" id="followingModalLabel">Following</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @forelse($followingList as $followedUser)
                        <a href="{{ route('profile.show', $followedUser) }}" class="d-flex align-items-center gap-2 text-decoration-none text-reset py-2 border-bottom">
                            <span class="framely-avatar-fallback" style="width: 34px; height: 34px; font-size: 0.85rem;">{{ strtoupper(substr($followedUser->name, 0, 1)) }}</span>
                            <div>
                                <div class="fw-semibold small">{{ '@' . $followedUser->username }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ $followedUser->name }}</div>
                            </div>
                        </a>
                    @empty
                        <p class="text-muted small mb-0">Not following anyone yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
