@extends('layouts.app')

@section('title', $profileUser->name . ' (@' . $profileUser->username . ') — Framely')

@section('content')
<div class="framely-card p-4 p-md-5 mb-4">
    <div class="row align-items-center g-4">
        <div class="col-auto">
            @if($profile->avatar_path)
                <img
                    src="{{ asset('storage/' . $profile->avatar_path) }}"
                    alt="{{ $profileUser->name }}"
                    class="rounded-circle object-fit-cover border"
                    style="width: 112px; height: 112px;"
                >
            @else
                <span class="framely-avatar-fallback" style="width: 112px; height: 112px; font-size: 2.25rem;">
                    {{ strtoupper(substr($profileUser->name, 0, 1)) }}
                </span>
            @endif
        </div>

        <div class="col">
            <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                <h1 class="h4 fw-bold mb-0">&#64;{{ $profileUser->username }}</h1>

                @if($profile->is_private)
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill">
                        <i class="bi bi-lock-fill me-1"></i>Private
                    </span>
                @endif

                @if($isOwnProfile)
                    <a href="{{ route('profile.edit') }}" class="btn btn-outline-secondary btn-sm fw-semibold">
                        <i class="bi bi-pencil me-1"></i>Edit Profile
                    </a>
                @else
                    <span class="badge bg-light text-dark border px-3 py-2">
                        @if($isFollowing)
                            Following
                        @elseif($hasPendingRequest)
                            Requested
                        @else
                            Public / Follow in Phase 6
                        @endif
                    </span>
                @endif
            </div>

            <div class="d-flex flex-wrap gap-4 mb-3 small">
                <div><span class="fw-bold">{{ $profile->posts_count }}</span> <span class="text-muted">posts</span></div>
                <div><span class="fw-bold">{{ $profile->followers_count }}</span> <span class="text-muted">followers</span></div>
                <div><span class="fw-bold">{{ $profile->following_count }}</span> <span class="text-muted">following</span></div>
            </div>

            <div class="fw-semibold">{{ $profileUser->name }}</div>
            @if($profile->bio)
                <p class="mb-1 text-secondary small" style="white-space: pre-line;">{{ $profile->bio }}</p>
            @endif
            @if($profile->website)
                <a
                    href="{{ $profile->website }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="small text-decoration-none fw-medium"
                >
                    <i class="bi bi-link-45deg"></i>{{ parse_url($profile->website, PHP_URL_HOST) ?? $profile->website }}
                </a>
            @endif
        </div>
    </div>
</div>

@if(! $canViewPosts)
    <div class="framely-card p-5 text-center">
        <div class="fs-1 text-muted mb-2"><i class="bi bi-lock"></i></div>
        <h2 class="h5 fw-bold mb-1">This account is private</h2>
        <p class="text-muted small mb-0">Follow &#64;{{ $profileUser->username }} to see their photos and videos.</p>
    </div>
@elseif($posts && $posts->count() > 0)
    <div class="row g-3">
        @foreach($posts as $post)
            @php
                $firstMedia = $post->media->first();
            @endphp
            <div class="col-6 col-md-4">
                <a href="{{ route('posts.show', $post) }}" class="d-block framely-card overflow-hidden position-relative ratio ratio-1x1 text-decoration-none">
                    @if($post->media->count() > 1)
                        <span class="position-absolute top-0 end-0 m-2 badge bg-dark bg-opacity-75 z-1">
                            <i class="bi bi-layers"></i>
                        </span>
                    @endif
                    @if($firstMedia && $firstMedia->media_type === 'image')
                        <img
                            src="{{ asset('storage/' . $firstMedia->file_path) }}"
                            alt="Post by {{ $profileUser->username }}"
                            class="w-100 h-100 object-fit-cover"
                            loading="lazy"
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
    <div class="framely-card p-5 text-center">
        <div class="fs-1 text-muted mb-2"><i class="bi bi-camera"></i></div>
        <h2 class="h5 fw-bold mb-1">No posts yet</h2>
        <p class="text-muted small mb-0">
            @if($isOwnProfile)
                When you share photos or videos in Phase 5, they will appear on your profile.
            @else
                &#64;{{ $profileUser->username }} hasn't shared any posts yet.
            @endif
        </p>
    </div>
@endif
@endsection
