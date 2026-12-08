@extends('layouts.app')

@section('title', 'Framely — Share Moments Visually')

@section('content')
<div class="row align-items-center justify-content-center py-4 g-5">
    <div class="col-lg-6">
        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 mb-3">
            Original Visual Social Platform
        </span>
        <h1 class="display-5 fw-bold mb-3">Share your perspective. Connect with creators.</h1>
        <p class="lead text-muted mb-4">
            Framely is a fast, privacy-first visual community for sharing photos, short videos, stories, and conversations without clutter.
        </p>
        <div class="d-flex flex-wrap gap-3">
            <a href="{{ route('register') }}" class="btn btn-framely btn-lg px-4">Create Account</a>
            <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-lg px-4">Sign In</a>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="framely-card p-4">
            <div class="d-flex align-items-center gap-3 mb-3">
                <span class="framely-avatar-fallback" style="width: 44px; height: 44px;">F</span>
                <div>
                    <div class="fw-semibold">Built for clarity & control</div>
                    <div class="text-muted small">Public & private profiles, stories, and direct threads</div>
                </div>
            </div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item px-0 d-flex align-items-center gap-2">
                    <i class="bi bi-shield-check text-primary"></i>
                    <span>Email verification & secure session management</span>
                </li>
                <li class="list-group-item px-0 d-flex align-items-center gap-2">
                    <i class="bi bi-images text-primary"></i>
                    <span>Multi-image carousels, videos & 24-hour stories</span>
                </li>
                <li class="list-group-item px-0 d-flex align-items-center gap-2">
                    <i class="bi bi-lock text-primary"></i>
                    <span>Private accounts with follow request approvals</span>
                </li>
            </ul>
        </div>
    </div>
</div>
@endsection
