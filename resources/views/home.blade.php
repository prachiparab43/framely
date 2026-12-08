@extends('layouts.app')

@section('title', 'Home — Framely')

@section('content')
<div class="framely-card p-4 mb-4">
    <div class="d-flex align-items-center gap-3 mb-3">
        @if($user->profile?->avatar_path)
            <img src="{{ asset('storage/' . $user->profile->avatar_path) }}" alt="{{ $user->name }}" class="rounded-circle object-fit-cover border" style="width: 52px; height: 52px;">
        @else
            <span class="framely-avatar-fallback" style="width: 52px; height: 52px; font-size: 1.2rem;">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </span>
        @endif
        <div class="flex-grow-1">
            <h1 class="h5 fw-bold mb-0">Welcome to Framely, {{ $user->name }}</h1>
            <div class="text-muted small">&#64;{{ $user->username }} &middot; Verified Account</div>
        </div>
        <a href="{{ route('profile.show', $user) }}" class="btn btn-outline-primary btn-sm">View Profile</a>
    </div>

    <p class="text-muted small mb-0">
        Your authentication session and user profile record (ID #{{ $user->profile?->id ?? 'pending' }}) are active.
        Upcoming modules will add profile editing, posts &amp; media feeds, likes/comments, stories, search, notifications, and messaging here.
    </p>
</div>
@endsection

@section('right_panel')
<div class="framely-card p-4">
    <h2 class="h6 fw-bold mb-3">Account Summary</h2>
    <div class="d-flex justify-content-between small mb-2">
        <span class="text-muted">Followers</span>
        <span class="fw-semibold">{{ $user->profile?->followers_count ?? 0 }}</span>
    </div>
    <div class="d-flex justify-content-between small mb-2">
        <span class="text-muted">Following</span>
        <span class="fw-semibold">{{ $user->profile?->following_count ?? 0 }}</span>
    </div>
    <div class="d-flex justify-content-between small">
        <span class="text-muted">Privacy</span>
        <span class="fw-semibold">{{ ($user->profile?->is_private ?? false) ? 'Private' : 'Public' }}</span>
    </div>
</div>
@endsection
