@extends('layouts.app')

@section('title', 'Settings — Framely')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9 d-flex flex-column gap-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h1 class="h4 fw-bold mb-0">Account Settings</h1>
            <div class="d-flex gap-2">
                <a href="{{ route('settings.export') }}" class="btn btn-outline-light btn-sm opacity-75">
                    <i class="bi bi-download me-1"></i>Download My Data
                </a>
                <a href="{{ route('profile.edit') }}" class="btn btn-outline-info btn-sm">
                    <i class="bi bi-person-gear me-1"></i>Edit Profile
                </a>
            </div>
        </div>

        {{-- Privacy Settings --}}
        <div class="framely-card p-4 framely-reveal" data-reveal>
            <h2 class="h6 fw-bold mb-3">Privacy</h2>
            <form method="POST" action="{{ route('settings.privacy') }}">
                @csrf
                @method('PUT')
                <div class="form-check form-switch mb-3">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        role="switch"
                        id="settings_is_private"
                        name="is_private"
                        value="1"
                        {{ $profile->is_private ? 'checked' : '' }}
                    >
                    <label class="form-check-label fw-medium" for="settings_is_private">
                        Private Account
                    </label>
                    <div class="small text-muted">
                        Only approved followers can view your posts and stories.
                    </div>
                </div>
                <button type="submit" class="btn btn-framely btn-sm">Save Privacy Setting</button>
            </form>
        </div>

        {{-- Change Password --}}
        <div class="framely-card p-4 framely-reveal" data-reveal>
            <h2 class="h6 fw-bold mb-3">Change Password</h2>
            <form method="POST" action="{{ route('settings.password') }}" novalidate>
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="current_password" class="form-label small fw-medium">Current Password</label>
                    <input
                        id="current_password"
                        type="password"
                        name="current_password"
                        class="form-control @error('current_password') is-invalid @enderror"
                        required
                    >
                    @error('current_password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="new_password" class="form-label small fw-medium">New Password</label>
                        <input
                            id="new_password"
                            type="password"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            required
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label small fw-medium">Confirm New Password</label>
                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            class="form-control"
                            required
                        >
                    </div>
                </div>

                <button type="submit" class="btn btn-framely btn-sm">Update Password</button>
            </form>
        </div>

        {{-- Blocked Users --}}
        <div class="framely-card p-4 framely-reveal" data-reveal>
            <h2 class="h6 fw-bold mb-3">Blocked Users ({{ $blockedUsers->count() }})</h2>
            @forelse($blockedUsers as $blocked)
                <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                    <div class="small">
                        <span class="fw-semibold">{{ '@' . $blocked->username }}</span>
                        <span class="text-muted ms-1">{{ $blocked->name }}</span>
                    </div>
                    <form method="POST" action="{{ route('blocks.destroy', $blocked) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-light btn-sm opacity-75">Unblock</button>
                    </form>
                </div>
            @empty
                <p class="text-muted small mb-0">You haven't blocked anyone.</p>
            @endforelse
        </div>

        {{-- Recent Submitted Reports --}}
        <div class="framely-card p-4 framely-reveal" data-reveal>
            <h2 class="h6 fw-bold mb-3">Your Submitted Reports</h2>
            @forelse($reports as $report)
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                    <div>
                        <span class="fw-semibold text-capitalize">{{ class_basename($report->reportable_type) }} #{{ $report->reportable_id }}</span>
                        <span class="text-muted">&middot; {{ str_replace('_', ' ', $report->reason) }}</span>
                    </div>
                    <span class="badge bg-secondary bg-opacity-25 text-reset border text-capitalize">{{ $report->status }}</span>
                </div>
            @empty
                <p class="text-muted small mb-0">No reports submitted.</p>
            @endforelse
        </div>

        {{-- Session & Danger Zone --}}
        <div class="framely-card p-4 border-danger-subtle framely-reveal" data-reveal>
            <h2 class="h6 fw-bold text-danger mb-2">Session &amp; Danger Zone</h2>
            <p class="text-muted small mb-3">
                Sign out of this device or permanently delete your account, posts, and uploaded media.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm opacity-75">Log Out</button>
                </form>

                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
                    Delete Account
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Delete Account Modal --}}
<div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-labelledby="deleteAccountModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('settings.account.destroy') }}" class="modal-content">
            @csrf
            @method('DELETE')
            <div class="modal-header">
                <h2 class="modal-title h6 fw-bold text-danger" id="deleteAccountModalLabel">Permanently Delete Account</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    This action cannot be undone. Enter your current password to confirm account deletion.
                </p>
                <label for="delete_account_password" class="form-label small fw-medium">Current Password</label>
                <input id="delete_account_password" type="password" name="password" class="form-control" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-light btn-sm opacity-75" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger btn-sm">Delete My Account</button>
            </div>
        </form>
    </div>
</div>
@endsection
