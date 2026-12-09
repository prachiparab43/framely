@extends('layouts.app')

@section('title', $activeHashtag ? '#' . $activeHashtag->name . ' — Explore — Framely' : 'Explore — Framely')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        @if($activeHashtag)
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('explore.index') }}" class="btn btn-sm btn-outline-light opacity-75">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h1 class="h4 fw-bold mb-0">#{{ $activeHashtag->name }}</h1>
                <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">{{ $activeHashtag->posts_count }} posts</span>
            </div>
        @else
            <h1 class="h4 fw-bold mb-0">Explore</h1>
            <p class="text-muted small mb-0">Discover public posts, trending hashtags, and creators.</p>
        @endif
    </div>

    <a href="{{ route('search.index') }}" class="btn btn-outline-light btn-sm opacity-75">
        <i class="bi bi-search me-1"></i>Search
    </a>
</div>

{{-- Trending Hashtags --}}
@if($trendingHashtags->isNotEmpty())
    <div class="framely-card p-3 mb-4 framely-reveal" data-reveal>
        <div class="small fw-semibold text-muted mb-2">Trending Hashtags</div>
        <div class="d-flex flex-wrap gap-2">
            @foreach($trendingHashtags as $tag)
                <a
                    href="{{ route('explore.hashtag', $tag->name) }}"
                    class="badge text-decoration-none px-3 py-2 {{ ($activeHashtag && $activeHashtag->name === $tag->name) ? 'bg-info text-dark fw-semibold' : 'bg-light text-reset border' }}"
                >
                    #{{ $tag->name }} <span class="opacity-75 ms-1">({{ $tag->posts_count }})</span>
                </a>
            @endforeach
        </div>
    </div>
@endif

{{-- Discover New Users --}}
@if(! $activeHashtag && $suggestedUsers->isNotEmpty())
    <div class="framely-card p-3 mb-4 framely-reveal" data-reveal>
        <div class="small fw-semibold text-muted mb-3">Discover Creators</div>
        <div class="row g-2">
            @foreach($suggestedUsers as $creator)
                <div class="col-6 col-md-3">
                    <div class="border rounded-3 p-3 text-center h-100 d-flex flex-column justify-content-between bg-light framely-grid-tile">
                        <a href="{{ route('profile.show', $creator) }}" class="text-decoration-none text-reset d-block mb-2">
                            @if($creator->profile?->avatar_path)
                                <img src="{{ asset('storage/' . $creator->profile->avatar_path) }}" alt="{{ $creator->name }}" class="rounded-circle object-fit-cover border mb-2" style="width: 48px; height: 48px;">
                            @else
                                <span class="framely-avatar-fallback mx-auto mb-2" style="width: 48px; height: 48px;">{{ strtoupper(substr($creator->name, 0, 1)) }}</span>
                            @endif
                            <div class="fw-semibold small text-truncate">{{ '@' . $creator->username }}</div>
                            <div class="text-muted text-truncate" style="font-size: 0.75rem;">{{ $creator->name }}</div>
                        </a>
                        <button
                            type="button"
                            class="btn btn-sm btn-framely w-100 js-follow-btn"
                            data-url="{{ route('follow.toggle', $creator) }}"
                        >
                            Follow
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

{{-- Explore Posts Grid --}}
@if($posts && $posts->count() > 0)
    <div class="row g-3">
        @foreach($posts as $post)
            @php $firstMedia = $post->media->first(); @endphp
            <div class="col-6 col-md-4">
                <a href="{{ route('posts.show', $post) }}" class="d-block framely-card framely-grid-tile overflow-hidden position-relative ratio ratio-1x1 text-decoration-none">
                    @if($post->media->count() > 1)
                        <span class="position-absolute top-0 end-0 m-2 badge bg-dark bg-opacity-75 z-1">
                            <i class="bi bi-layers"></i>
                        </span>
                    @endif
                    @if($firstMedia && $firstMedia->media_type === 'image')
                        <img src="{{ asset('storage/' . ($firstMedia->thumbnail_path ?? $firstMedia->file_path)) }}" alt="Post by {{ $post->user->username }}" class="w-100 h-100 object-fit-cover" loading="lazy" decoding="async">
                    @elseif($firstMedia)
                        <div class="d-flex align-items-center justify-content-center bg-dark text-white">
                            <i class="bi bi-play-circle fs-1"></i>
                        </div>
                    @else
                        <div class="p-3 d-flex align-items-center justify-content-center text-muted small text-center">
                            {{ \Illuminate\Support\Str::limit($post->caption, 80) }}
                        </div>
                    @endif
                    <div class="position-absolute bottom-0 start-0 end-0 p-2 bg-black bg-opacity-50 text-white d-flex justify-content-between small" style="font-size: 0.75rem;">
                        <span class="text-truncate">{{ '@' . $post->user->username }}</span>
                        <span class="flex-shrink-0 ms-2">
                            <i class="bi bi-heart-fill text-danger me-1"></i>{{ $post->likes_count }}
                        </span>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="mt-4">
        {{ $posts->links() }}
    </div>
@else
    <div class="framely-card p-5 text-center framely-reveal" data-reveal>
        <div class="fs-1 text-info mb-2"><i class="bi bi-compass"></i></div>
        <h2 class="h5 fw-bold mb-1">No posts found</h2>
        <p class="text-muted small mb-0">
            {{ $activeHashtag ? 'No visible posts are tagged with #' . $activeHashtag->name . ' yet.' : 'Public posts will appear here as creators share.' }}
        </p>
    </div>
@endif
@endsection
