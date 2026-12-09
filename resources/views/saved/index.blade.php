@extends('layouts.app')

@section('title', 'Saved Posts — Framely')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 fw-bold mb-0">Saved Posts</h1>
        <p class="text-muted small mb-0">Only you can see posts you've bookmarked.</p>
    </div>
    <a href="{{ route('profile.show', auth()->user()) }}" class="btn btn-outline-light btn-sm opacity-75">Back to Profile</a>
</div>

@if($posts->count() > 0)
    <div class="row g-3">
        @foreach($posts as $post)
            @php $firstMedia = $post->media->first(); @endphp
            <div class="col-6 col-md-4">
                <a href="{{ route('posts.show', $post) }}" class="d-block framely-card framely-grid-tile overflow-hidden position-relative ratio ratio-1x1 text-decoration-none">
                    @if($firstMedia && $firstMedia->media_type === 'image')
                        <img src="{{ asset('storage/' . ($firstMedia->thumbnail_path ?? $firstMedia->file_path)) }}" alt="Saved post" class="w-100 h-100 object-fit-cover" loading="lazy" decoding="async">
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
        <div class="fs-1 text-info mb-2"><i class="bi bi-bookmark"></i></div>
        <h2 class="h5 fw-bold mb-1">No saved posts yet</h2>
        <p class="text-muted small mb-0">Tap the bookmark icon on any post to save it for later.</p>
    </div>
@endif
@endsection
