@extends('layouts.app')

@section('title', 'Add Story — Framely')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7 framely-reveal" data-reveal>
        <div class="framely-card p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h4 fw-bold mb-0">Add to Your Story</h1>
                    <p class="text-muted small mb-0">Visible to your followers for 24 hours.</p>
                </div>
                <a href="{{ route('home') }}" class="btn btn-outline-light btn-sm opacity-75">Cancel</a>
            </div>

            <form method="POST" action="{{ route('stories.store') }}" enctype="multipart/form-data" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="story-media" class="form-label fw-medium small">Photo or Short Video</label>
                    <input
                        id="story-media"
                        type="file"
                        name="media"
                        accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm"
                        class="form-control @error('media') is-invalid @enderror"
                        required
                    >
                    @error('media')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Supports JPG, PNG, WebP (up to 10 MB) or MP4/MOV/WebM (up to 35 MB).</div>
                </div>

                <div id="story-preview-box" class="mb-3 text-center d-none">
                    <img id="story-preview-img" src="" alt="Story preview" class="rounded-3 border d-none mx-auto" style="max-height: 360px; object-fit: contain;">
                    <video id="story-preview-video" src="" class="rounded-3 border d-none mx-auto" style="max-height: 360px;" controls muted></video>
                </div>

                <div class="mb-4">
                    <label for="story-caption" class="form-label fw-medium small">Caption (optional)</label>
                    <input
                        id="story-caption"
                        type="text"
                        name="caption"
                        value="{{ old('caption') }}"
                        maxlength="255"
                        class="form-control @error('caption') is-invalid @enderror"
                        placeholder="Add a short note to your story..."
                    >
                    @error('caption')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('home') }}" class="btn btn-outline-light opacity-75">Cancel</a>
                    <button type="submit" class="btn btn-framely px-4">Share Story</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
