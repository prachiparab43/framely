@extends('layouts.app')

@section('title', 'Search — Framely')

@section('content')
<div class="framely-card p-4 mb-4 framely-reveal" data-reveal>
    <h1 class="h4 fw-bold mb-3">Search</h1>

    <form method="GET" action="{{ route('search.index') }}" class="position-relative">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input
                id="live-search-input"
                type="search"
                name="q"
                value="{{ $query }}"
                class="form-control"
                placeholder="Search users (@username), full names, or #hashtags..."
                autocomplete="off"
                data-search-url="{{ route('search.index') }}"
            >
            <input type="hidden" name="type" value="{{ $type }}">
            <button type="submit" class="btn btn-framely">Search</button>
        </div>

        <div id="live-search-dropdown" class="list-group position-absolute w-100 shadow mt-1 z-3 framely-card d-none"></div>
    </form>

    @if($cleanTerm !== '')
        <ul class="nav nav-pills nav-fill gap-2 mt-3 small">
            @foreach(['all' => 'All', 'users' => 'People', 'hashtags' => 'Hashtags', 'posts' => 'Posts'] as $tabKey => $tabLabel)
                <li class="nav-item">
                    <a
                        class="nav-link py-1 {{ $type === $tabKey ? 'active' : 'bg-light text-reset border' }}"
                        href="{{ route('search.index', ['q' => $query, 'type' => $tabKey]) }}"
                    >
                        {{ $tabLabel }}
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>

@if($cleanTerm === '')
    @if($trendingHashtags->isNotEmpty())
        <div class="framely-card p-4 framely-reveal" data-reveal>
            <h2 class="h6 fw-bold mb-3">Popular Hashtags</h2>
            <div class="d-flex flex-wrap gap-2">
                @foreach($trendingHashtags as $tag)
                    <a href="{{ route('explore.hashtag', $tag->name) }}" class="badge bg-light text-reset border text-decoration-none px-3 py-2">
                        #{{ $tag->name }} <span class="text-muted">({{ $tag->posts_count }})</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
@else
    @if(in_array($type, ['all', 'users'], true))
        <div class="framely-card p-4 mb-4 framely-reveal" data-reveal>
            <h2 class="h6 fw-bold mb-3">People ({{ $users->count() }})</h2>
            @forelse($users as $foundUser)
                <div class="d-flex align-items-center justify-content-between gap-2 py-2 border-bottom">
                    <a href="{{ route('profile.show', $foundUser) }}" class="d-flex align-items-center gap-3 text-decoration-none text-reset overflow-hidden">
                        @if($foundUser->profile?->avatar_path)
                            <img src="{{ asset('storage/' . $foundUser->profile->avatar_path) }}" alt="{{ $foundUser->name }}" class="rounded-circle object-fit-cover border" style="width: 40px; height: 40px;">
                        @else
                            <span class="framely-avatar-fallback" style="width: 40px; height: 40px;">{{ strtoupper(substr($foundUser->name, 0, 1)) }}</span>
                        @endif
                        <div class="overflow-hidden">
                            <div class="fw-semibold small text-truncate">{{ '@' . $foundUser->username }}</div>
                            <div class="text-muted text-truncate" style="font-size: 0.78rem;">{{ $foundUser->name }}</div>
                        </div>
                    </a>
                    <a href="{{ route('profile.show', $foundUser) }}" class="btn btn-sm btn-outline-light opacity-75 flex-shrink-0">Profile</a>
                </div>
            @empty
                <p class="text-muted small mb-0">No matching users found.</p>
            @endforelse
        </div>
    @endif

    @if(in_array($type, ['all', 'hashtags'], true))
        <div class="framely-card p-4 mb-4 framely-reveal" data-reveal>
            <h2 class="h6 fw-bold mb-3">Hashtags ({{ $hashtags->count() }})</h2>
            @if($hashtags->isNotEmpty())
                <div class="d-flex flex-wrap gap-2">
                    @foreach($hashtags as $tag)
                        <a href="{{ route('explore.hashtag', $tag->name) }}" class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 text-decoration-none px-3 py-2">
                            #{{ $tag->name }} ({{ $tag->posts_count }})
                        </a>
                    @endforeach
                </div>
            @else
                <p class="text-muted small mb-0">No matching hashtags found.</p>
            @endif
        </div>
    @endif

    @if(in_array($type, ['all', 'posts'], true))
        <div class="framely-card p-4 framely-reveal" data-reveal>
            <h2 class="h6 fw-bold mb-3">Posts ({{ $posts->count() }})</h2>
            @if($posts->isNotEmpty())
                <div class="row g-3">
                    @foreach($posts as $post)
                        @php $firstMedia = $post->media->first(); @endphp
                        <div class="col-6 col-md-4">
                            <a href="{{ route('posts.show', $post) }}" class="d-block framely-card framely-grid-tile overflow-hidden position-relative ratio ratio-1x1 text-decoration-none">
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
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-muted small mb-0">No matching posts found.</p>
            @endif
        </div>
    @endif
@endif
@endsection
