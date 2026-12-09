@extends('layouts.app')

@section('title', 'Edit Post — Framely')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 framely-reveal" data-reveal>
        <div class="framely-card p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h4 fw-bold mb-0">Edit Post</h1>
                <a href="{{ route('posts.show', $post) }}" class="btn btn-outline-light btn-sm opacity-75">Back</a>
            </div>

            @if($post->media->isNotEmpty())
                <div class="row g-2 mb-4">
                    @foreach($post->media as $media)
                        <div class="col-3 col-md-2">
                            <div class="ratio ratio-1x1 bg-dark rounded overflow-hidden border">
                                @if($media->media_type === 'image')
                                    <img src="{{ asset('storage/' . $media->file_path) }}" class="w-100 h-100 object-fit-cover" alt="Post media">
                                @else
                                    <div class="d-flex align-items-center justify-content-center text-white">
                                        <i class="bi bi-play-circle"></i>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('posts.update', $post) }}" novalidate>
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="caption" class="form-label fw-medium small">Caption</label>
                    <textarea
                        id="caption"
                        name="caption"
                        rows="4"
                        maxlength="2200"
                        class="form-control @error('caption') is-invalid @enderror"
                    >{{ old('caption', $post->caption) }}</textarea>
                    @error('caption')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="location" class="form-label fw-medium small">Location</label>
                    <input
                        id="location"
                        type="text"
                        name="location"
                        value="{{ old('location', $post->location) }}"
                        maxlength="120"
                        class="form-control @error('location') is-invalid @enderror"
                    >
                    @error('location')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-check form-switch p-3 bg-light rounded-3 mb-4 ps-5 border">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        role="switch"
                        id="comments_disabled"
                        name="comments_disabled"
                        value="1"
                        {{ old('comments_disabled', $post->comments_disabled) ? 'checked' : '' }}
                    >
                    <label class="form-check-label fw-medium" for="comments_disabled">
                        Turn off commenting
                    </label>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('posts.show', $post) }}" class="btn btn-outline-light opacity-75">Cancel</a>
                    <button type="submit" class="btn btn-framely px-4">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
