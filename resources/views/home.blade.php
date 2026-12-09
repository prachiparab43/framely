@extends('layouts.app')

@section('title', 'Home — Framely')

@section('content')
{{-- Top Stories Bar --}}
<section class="framely-card p-3 mb-4 framely-reveal" data-reveal aria-label="Stories">
    <div class="d-flex align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3 overflow-auto pb-1">
            <a href="{{ route('stories.create') }}" class="text-center flex-shrink-0 text-decoration-none text-reset">
                <div class="rounded-circle border border-2 border-dashed border-info d-flex align-items-center justify-content-center mx-auto mb-1 bg-info bg-opacity-10 text-info" style="width: 58px; height: 58px;">
                    <i class="bi bi-plus-lg fs-4"></i>
                </div>
                <div class="text-truncate" style="max-width: 68px; font-size: 0.72rem;">Add Story</div>
            </a>

            @foreach($storyTrayUsers as $storyUser)
                @php
                    $hasUnseen = $storyUser->stories->contains(fn ($s) => ! (bool) ($s->is_viewed_by_auth ?? false));
                @endphp
                <a href="{{ route('stories.show', $storyUser) }}" class="text-center flex-shrink-0 text-decoration-none text-reset">
                    <div
                        class="mx-auto mb-1 d-flex align-items-center justify-content-center {{ $hasUnseen ? 'framely-story-ring' : 'rounded-circle p-1 border border-2 border-secondary border-opacity-50' }}"
                        style="width: 58px; height: 58px;"
                    >
                        @if($storyUser->profile?->avatar_path)
                            <img src="{{ asset('storage/' . $storyUser->profile->avatar_path) }}" alt="{{ $storyUser->name }}" class="rounded-circle object-fit-cover w-100 h-100 border border-2 border-dark">
                        @else
                            <span class="framely-avatar-fallback w-100 h-100" style="font-size: 1rem;">{{ strtoupper(substr($storyUser->name, 0, 1)) }}</span>
                        @endif
                    </div>
                    <div class="text-truncate {{ $hasUnseen ? 'fw-semibold text-white' : 'text-muted' }}" style="max-width: 68px; font-size: 0.72rem;">
                        {{ $storyUser->id === $user->id ? 'Your Story' : $storyUser->username }}
                    </div>
                </a>
            @endforeach
        </div>

        <a href="{{ route('posts.create') }}" class="btn btn-framely btn-sm flex-shrink-0">
            <i class="bi bi-plus-lg me-1"></i>New Post
        </a>
    </div>
</section>

{{-- Central Chronological Feed --}}
<div id="feed-posts-container">
    @forelse($posts as $post)
        @include('partials.post-card', ['post' => $post])
    @empty
        <div class="framely-card p-5 text-center framely-reveal" data-reveal>
            <div class="fs-1 text-info mb-2"><i class="bi bi-images"></i></div>
            <h2 class="h5 fw-bold mb-1">Your feed is quiet</h2>
            <p class="text-muted small mb-3">Create your first post or follow creators to see photos and videos here.</p>
            <a href="{{ route('posts.create') }}" class="btn btn-framely">Create First Post</a>
        </div>
    @endforelse
</div>

@if($posts->hasMorePages())
    <div class="text-center my-4" id="feed-pagination-wrapper">
        <button
            type="button"
            id="load-more-posts-btn"
            class="btn btn-outline-info px-4"
            data-next-page="{{ $posts->currentPage() + 1 }}"
            data-feed-url="{{ route('home') }}"
        >
            Load More Posts
        </button>
    </div>
@endif
@endsection

@section('right_panel')
<div class="framely-card framely-card-interactive p-4 mb-4 framely-reveal" data-reveal>
    <a href="{{ route('profile.show', $user) }}" class="d-flex align-items-center gap-3 text-decoration-none text-reset mb-3">
        @if($user->profile?->avatar_path)
            <img src="{{ asset('storage/' . $user->profile->avatar_path) }}" alt="{{ $user->name }}" class="rounded-circle object-fit-cover border" style="width: 48px; height: 48px;">
        @else
            <span class="framely-avatar-fallback" style="width: 48px; height: 48px;">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
        @endif
        <div class="overflow-hidden">
            <div class="fw-bold text-truncate">{{ '@' . $user->username }}</div>
            <div class="text-muted small text-truncate">{{ $user->name }}</div>
        </div>
    </a>
    <div class="d-flex justify-content-between small text-muted pt-2 border-top">
        <span><strong class="text-white">{{ $user->profile?->posts_count ?? 0 }}</strong> posts</span>
        <span><strong class="text-white">{{ $user->profile?->followers_count ?? 0 }}</strong> followers</span>
        <span><strong class="text-white">{{ $user->profile?->following_count ?? 0 }}</strong> following</span>
    </div>
</div>

<div class="framely-card p-4 framely-reveal" data-reveal>
    <h2 class="h6 fw-bold mb-3">Suggested Accounts</h2>
    @forelse($suggestedUsers as $suggested)
        <div class="d-flex align-items-center justify-content-between gap-2 mb-3 last:mb-0">
            <a href="{{ route('profile.show', $suggested) }}" class="d-flex align-items-center gap-2 text-decoration-none text-reset overflow-hidden">
                @if($suggested->profile?->avatar_path)
                    <img src="{{ asset('storage/' . $suggested->profile->avatar_path) }}" alt="{{ $suggested->name }}" class="rounded-circle object-fit-cover border" style="width: 36px; height: 36px;">
                @else
                    <span class="framely-avatar-fallback" style="width: 36px; height: 36px; font-size: 0.85rem;">{{ strtoupper(substr($suggested->name, 0, 1)) }}</span>
                @endif
                <div class="overflow-hidden">
                    <div class="fw-semibold small text-truncate">{{ '@' . $suggested->username }}</div>
                    <div class="text-muted text-truncate" style="font-size: 0.75rem;">{{ $suggested->name }}</div>
                </div>
            </a>
            <button
                type="button"
                class="btn btn-sm btn-framely flex-shrink-0 js-follow-btn"
                data-url="{{ route('follow.toggle', $suggested) }}"
            >
                Follow
            </button>
        </div>
    @empty
        <p class="text-muted small mb-0">No new suggestions right now.</p>
    @endforelse
</div>
@endsection
