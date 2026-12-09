@extends('layouts.app')

@section('title', '@' . $author->username . ' Stories — Framely')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6 framely-3d-stage">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="{{ route('home') }}" class="btn btn-sm btn-outline-light opacity-75">
                <i class="bi bi-arrow-left me-1"></i>Back to Feed
            </a>
            <a href="{{ route('stories.create') }}" class="btn btn-sm btn-framely">
                <i class="bi bi-plus-lg me-1"></i>Add Story
            </a>
        </div>

        <div
            id="story-viewer"
            class="framely-card framely-3d-card bg-black bg-opacity-75 text-white overflow-hidden position-relative"
            data-home-url="{{ route('home') }}"
            style="min-height: 560px;"
        >
            {{-- Top Progress Bars --}}
            <div class="p-3 position-relative z-2" style="background: linear-gradient(to bottom, rgba(2,6,23,0.85), transparent);">
                <div class="d-flex gap-1 mb-2" id="story-progress-bars">
                    @foreach($stories as $index => $story)
                        <div class="progress flex-grow-1 bg-white bg-opacity-25" style="height: 3px;">
                            <div
                                class="progress-bar bg-info js-story-progress-fill"
                                data-segment-index="{{ $index }}"
                                style="width: 0%; transition: none;"
                            ></div>
                        </div>
                    @endforeach
                </div>

                <div class="d-flex align-items-center justify-content-between">
                    <a href="{{ route('profile.show', $author) }}" class="d-flex align-items-center gap-2 text-white text-decoration-none">
                        @if($author->profile?->avatar_path)
                            <img src="{{ asset('storage/' . $author->profile->avatar_path) }}" alt="{{ $author->name }}" class="rounded-circle object-fit-cover border border-info" style="width: 34px; height: 34px;">
                        @else
                            <span class="framely-avatar-fallback" style="width: 34px; height: 34px; font-size: 0.85rem;">{{ strtoupper(substr($author->name, 0, 1)) }}</span>
                        @endif
                        <div>
                            <div class="fw-semibold small lh-sm">{{ '@' . $author->username }}</div>
                            <div id="story-timestamp" class="text-white-50" style="font-size: 0.72rem;">
                                {{ $stories->first()->created_at->diffForHumans() }}
                            </div>
                        </div>
                    </a>

                    <div class="d-flex align-items-center gap-2">
                        <button type="button" id="story-pause-btn" class="btn btn-sm btn-outline-light" aria-label="Pause story">
                            <i class="bi bi-pause-fill"></i>
                        </button>
                        @if($isOwner)
                            <button type="button" class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#storyViewersModal">
                                <i class="bi bi-eye me-1"></i><span id="story-owner-views-count">{{ $stories->first()->views_count }}</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Story Slides --}}
            <div class="position-relative d-flex align-items-center justify-content-center" style="min-height: 440px;">
                @foreach($stories as $index => $story)
                    <div
                        class="js-story-slide w-100 text-center {{ $index === 0 ? '' : 'd-none' }}"
                        data-index="{{ $index }}"
                        data-story-id="{{ $story->id }}"
                        data-view-url="{{ route('stories.view', $story) }}"
                        data-media-type="{{ $story->media_type }}"
                        data-time="{{ $story->created_at->diffForHumans() }}"
                        data-views-count="{{ $story->views_count }}"
                    >
                        @if($story->media_type === 'video')
                            <video class="w-100 js-story-video" style="max-height: 480px; object-fit: contain;" playsinline controls>
                                <source src="{{ asset('storage/' . $story->media_path) }}" type="{{ $story->mime_type }}">
                            </video>
                        @else
                            <img
                                src="{{ asset('storage/' . $story->media_path) }}"
                                alt="Story by {{ $author->username }}"
                                class="w-100"
                                style="max-height: 480px; object-fit: contain;"
                            >
                        @endif

                        @if($story->caption)
                            <div class="px-3 py-2 bg-black bg-opacity-50 small mt-2">{{ $story->caption }}</div>
                        @endif

                        @if($isOwner)
                            <div class="mt-2 pb-2">
                                <form method="POST" action="{{ route('stories.destroy', $story) }}" data-confirm="Delete this story?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash me-1"></i>Delete Story
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Prev / Next Controls --}}
            <div class="d-flex justify-content-between align-items-center p-3 border-top">
                <button type="button" id="story-prev-btn" class="btn btn-sm btn-outline-light">
                    <i class="bi bi-chevron-left me-1"></i>Previous
                </button>
                <span class="small text-white-50" id="story-counter">1 / {{ $stories->count() }}</span>
                <button type="button" id="story-next-btn" class="btn btn-sm btn-outline-light">
                    Next<i class="bi bi-chevron-right ms-1"></i>
                </button>
            </div>
        </div>
    </div>
</div>

@if($isOwner)
    <div class="modal fade" id="storyViewersModal" tabindex="-1" aria-labelledby="storyViewersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-bold" id="storyViewersModalLabel">Story Viewers</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @foreach($stories as $index => $story)
                        <div class="js-story-viewers-panel {{ $index === 0 ? '' : 'd-none' }}" data-index="{{ $index }}">
                            @forelse($story->views as $view)
                                <a href="{{ route('profile.show', $view->viewer) }}" class="d-flex align-items-center justify-content-between py-2 border-bottom text-decoration-none text-reset">
                                    <span class="fw-semibold small">{{ '@' . $view->viewer->username }}</span>
                                    <span class="text-muted" style="font-size: 0.75rem;">{{ $view->viewed_at->diffForHumans() }}</span>
                                </a>
                            @empty
                                <p class="text-muted small mb-0">No viewers yet for this story.</p>
                            @endforelse
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
