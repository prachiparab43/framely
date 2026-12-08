@extends('layouts.app')

@section('title', 'Edit Profile — Framely')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="framely-card p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h4 fw-bold mb-0">Edit Profile</h1>
                <a href="{{ route('profile.show', $user) }}" class="btn btn-outline-secondary btn-sm">
                    Back to Profile
                </a>
            </div>

            {{-- Avatar preview + optional removal --}}
            <div class="d-flex flex-wrap align-items-center gap-3 p-3 bg-light rounded-3 mb-4">
                @if($profile->avatar_path)
                    <img
                        id="avatarPreviewImg"
                        src="{{ asset('storage/' . $profile->avatar_path) }}"
                        alt="{{ $user->name }}"
                        class="rounded-circle object-fit-cover border"
                        style="width: 72px; height: 72px;"
                    >
                @else
                    <span id="avatarPreviewFallback" class="framely-avatar-fallback" style="width: 72px; height: 72px; font-size: 1.5rem;">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </span>
                    <img
                        id="avatarPreviewImg"
                        src=""
                        alt="{{ $user->name }}"
                        class="rounded-circle object-fit-cover border d-none"
                        style="width: 72px; height: 72px;"
                    >
                @endif

                <div class="flex-grow-1">
                    <div class="fw-semibold">{{ $user->name }}</div>
                    <div class="text-muted small">&#64;{{ $user->username }}</div>
                </div>

                @if($profile->avatar_path)
                    <form method="POST" action="{{ route('profile.avatar.destroy') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            Remove Photo
                        </button>
                    </form>
                @endif
            </div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" novalidate>
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="avatar" class="form-label fw-medium">Change Profile Photo</label>
                    <input
                        id="avatar"
                        type="file"
                        name="avatar"
                        accept="image/jpeg,image/png,image/webp"
                        class="form-control @error('avatar') is-invalid @enderror"
                    >
                    @error('avatar')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">JPG, PNG, or WebP up to 5 MB. Cropped automatically to 400&times;400.</div>
                </div>

                <div class="mb-3">
                    <label for="name" class="form-label fw-medium">Full Name</label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        class="form-control @error('name') is-invalid @enderror"
                        required
                    >
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="username" class="form-label fw-medium">Username</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text">&#64;</span>
                        <input
                            id="username"
                            type="text"
                            name="username"
                            value="{{ old('username', $user->username) }}"
                            class="form-control @error('username') is-invalid @enderror"
                            required
                        >
                        @error('username')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="bio" class="form-label fw-medium">Bio</label>
                    <textarea
                        id="bio"
                        name="bio"
                        rows="3"
                        maxlength="500"
                        class="form-control @error('bio') is-invalid @enderror"
                        placeholder="Tell people a bit about yourself..."
                    >{{ old('bio', $profile->bio) }}</textarea>
                    @error('bio')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Maximum 500 characters.</div>
                </div>

                <div class="mb-4">
                    <label for="website" class="form-label fw-medium">Website</label>
                    <input
                        id="website"
                        type="url"
                        name="website"
                        value="{{ old('website', $profile->website) }}"
                        class="form-control @error('website') is-invalid @enderror"
                        placeholder="https://example.com"
                    >
                    @error('website')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-check form-switch p-3 bg-light rounded-3 mb-4 ps-5">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        role="switch"
                        id="is_private"
                        name="is_private"
                        value="1"
                        {{ old('is_private', $profile->is_private) ? 'checked' : '' }}
                    >
                    <label class="form-check-label fw-medium" for="is_private">
                        Private Account
                    </label>
                    <div class="small text-muted">
                        When enabled, only approved followers can view your posts and stories.
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('profile.show', $user) }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-framely px-4">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('avatar')?.addEventListener('change', function (event) {
    const file = event.target.files?.[0];
    if (!file) return;
    const preview = document.getElementById('avatarPreviewImg');
    const fallback = document.getElementById('avatarPreviewFallback');
    if (preview) {
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('d-none');
    }
    if (fallback) {
        fallback.classList.add('d-none');
    }
});
</script>
@endsection
