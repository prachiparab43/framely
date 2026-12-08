@extends('layouts.app')

@section('title', 'Create Post — Framely')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="framely-card p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h4 fw-bold mb-0">Create New Post</h1>
                <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm">Cancel</a>
            </div>

            <form method="POST" action="{{ route('posts.store') }}" enctype="multipart/form-data" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="media" class="form-label fw-medium">Photos or Videos</label>
                    <input
                        id="media"
                        type="file"
                        name="media[]"
                        multiple
                        accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm"
                        class="form-control @error('media') is-invalid @enderror @error('media.*') is-invalid @enderror"
                        required
                    >
                    @error('media')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    @error('media.*')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">
                        Select up to 10 items. Images (JPG/PNG/WebP up to 10 MB) are automatically optimized; videos (MP4/MOV/WebM up to 35 MB).
                    </div>
                </div>

                <div id="mediaPreviewGrid" class="row g-2 mb-3 d-none"></div>

                <div class="mb-3">
                    <label for="caption" class="form-label fw-medium">Caption</label>
                    <textarea
                        id="caption"
                        name="caption"
                        rows="4"
                        maxlength="2200"
                        class="form-control @error('caption') is-invalid @enderror"
                        placeholder="Write a caption and add #hashtags..."
                    >{{ old('caption') }}</textarea>
                    @error('caption')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Use #hashtags (for example <code>#photography #citylife</code>) to make your post discoverable.</div>
                </div>

                <div class="mb-3">
                    <label for="location" class="form-label fw-medium">Location (optional)</label>
                    <input
                        id="location"
                        type="text"
                        name="location"
                        value="{{ old('location') }}"
                        maxlength="120"
                        class="form-control @error('location') is-invalid @enderror"
                        placeholder="Add location"
                    >
                    @error('location')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-check form-switch p-3 bg-light rounded-3 mb-4 ps-5">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        role="switch"
                        id="comments_disabled"
                        name="comments_disabled"
                        value="1"
                        {{ old('comments_disabled') ? 'checked' : '' }}
                    >
                    <label class="form-check-label fw-medium" for="comments_disabled">
                        Turn off commenting
                    </label>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-framely px-4">
                        <i class="bi bi-send me-1"></i>Share Post
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('media')?.addEventListener('change', function (event) {
    const grid = document.getElementById('mediaPreviewGrid');
    if (!grid) return;
    grid.innerHTML = '';

    const files = Array.from(event.target.files || []);
    if (files.length === 0) {
        grid.classList.add('d-none');
        return;
    }

    grid.classList.remove('d-none');
    files.slice(0, 10).forEach((file) => {
        const col = document.createElement('div');
        col.className = 'col-4 col-md-3';
        const url = URL.createObjectURL(file);

        if (file.type.startsWith('video/')) {
            col.innerHTML = `<div class="ratio ratio-1x1 bg-dark rounded overflow-hidden"><video src="${url}" class="w-100 h-100 object-fit-cover" muted></video></div>`;
        } else {
            col.innerHTML = `<div class="ratio ratio-1x1 bg-light rounded overflow-hidden border"><img src="${url}" class="w-100 h-100 object-fit-cover" alt="Preview"></div>`;
        }
        grid.appendChild(col);
    });
});
</script>
@endsection
