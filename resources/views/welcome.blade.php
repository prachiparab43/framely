@extends('layouts.app')

@section('title', 'Framely — Share Moments Visually')

@section('content')
<section class="row align-items-center justify-content-between py-4 py-lg-5 g-5">
    <div class="col-lg-6 framely-reveal" data-reveal>
        <span class="framely-pill-badge mb-3">
            <i class="bi bi-stars text-info"></i>
            <span>Original Visual Social Platform</span>
        </span>
        <h1 class="display-5 fw-bold mb-3">
            Share your perspective.
            <span class="d-block framely-brand-text">Connect in vivid depth.</span>
        </h1>
        <p class="lead text-muted mb-4">
            Framely is a fast, privacy-first visual community for sharing photos, short videos, 24-hour stories, and conversations without clutter.
        </p>
        <div class="d-flex flex-wrap gap-3 mb-4">
            <a href="{{ route('register') }}" class="btn btn-framely btn-lg px-4">Create Account</a>
            <a href="{{ route('login') }}" class="btn btn-outline-light btn-lg px-4 opacity-75">Sign In</a>
        </div>
        <div class="d-flex flex-wrap gap-3 small text-muted">
            <span><i class="bi bi-shield-check text-info me-1"></i>Verified Accounts</span>
            <span><i class="bi bi-lock text-info me-1"></i>Private Profiles</span>
            <span><i class="bi bi-lightning-charge text-info me-1"></i>Lightweight &amp; Fast</span>
        </div>
    </div>

    <div class="col-lg-6 framely-3d-stage framely-reveal" data-reveal>
        <div class="position-relative px-2 py-3 framely-3d-float">
            {{-- Main Interactive 3D Glass Card --}}
            <div class="framely-card framely-3d-card p-4" data-tilt data-tilt-max="6">
                <div class="d-flex align-items-center justify-content-between mb-3 framely-3d-layer-1">
                    <div class="d-flex align-items-center gap-3">
                        <div class="framely-story-ring">
                            <span class="framely-avatar-fallback" style="width: 42px; height: 42px;">F</span>
                        </div>
                        <div>
                            <div class="fw-semibold">Built for clarity &amp; control</div>
                            <div class="text-muted small">Public &amp; private profiles, stories, and direct threads</div>
                        </div>
                    </div>
                    <span class="badge rounded-pill bg-info-subtle text-info border border-info-subtle">Live</span>
                </div>

                {{-- Layered Visual Frame --}}
                <div class="framely-hero-visual p-4 mb-3 framely-3d-layer-2">
                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <span class="badge bg-black bg-opacity-50 border border-light border-opacity-25">
                            <i class="bi bi-camera me-1 text-info"></i>Carousel &amp; Video
                        </span>
                        <span class="badge bg-black bg-opacity-50 border border-light border-opacity-25">
                            <i class="bi bi-clock-history me-1 text-info"></i>24h Stories
                        </span>
                    </div>
                    <div class="text-center py-3">
                        <div class="fw-bold fs-5 text-white mb-1">Visual Feed &amp; Explore</div>
                        <div class="small text-white-50">Chronological posts, hashtags, and instant search</div>
                    </div>
                </div>

                <ul class="list-group list-group-flush small framely-3d-layer-1 mb-2">
                    <li class="list-group-item px-0 d-flex align-items-center gap-2">
                        <i class="bi bi-shield-check text-info"></i>
                        <span>Email verification &amp; secure session management</span>
                    </li>
                    <li class="list-group-item px-0 d-flex align-items-center gap-2">
                        <i class="bi bi-images text-info"></i>
                        <span>Multi-image carousels, videos &amp; 24-hour stories</span>
                    </li>
                    <li class="list-group-item px-0 d-flex align-items-center gap-2">
                        <i class="bi bi-lock text-info"></i>
                        <span>Private accounts with follow request approvals</span>
                    </li>
                </ul>
            </div>

            {{-- Floating Depth Accent Chips (desktop) --}}
            <div class="framely-floating-chip px-3 py-2 d-none d-md-inline-flex align-items-center gap-2 position-absolute small" style="top: -18px; right: 1.25rem;">
                <i class="bi bi-heart-fill text-danger"></i>
                <span class="fw-semibold">Real-time AJAX</span>
            </div>
            <div class="framely-floating-chip px-3 py-2 d-none d-md-inline-flex align-items-center gap-2 position-absolute small" style="bottom: -18px; left: 1.25rem;">
                <i class="bi bi-chat-dots-fill text-info"></i>
                <span class="fw-semibold">1-to-1 Messaging</span>
            </div>
        </div>
    </div>
</section>

<section class="row g-4 pt-3 pb-4">
    <div class="col-md-4 framely-reveal" data-reveal>
        <div class="framely-card framely-card-interactive p-4 h-100">
            <div class="framely-avatar-fallback mb-3" style="width: 42px; height: 42px;">
                <i class="bi bi-collection-play"></i>
            </div>
            <h2 class="h6 fw-bold mb-2">Rich Visual Stories &amp; Posts</h2>
            <p class="text-muted small mb-0">
                Share up to 10-slide image &amp; video carousels, tag <span class="text-info">#hashtags</span>, and publish 24-hour stories with viewer tracking.
            </p>
        </div>
    </div>

    <div class="col-md-4 framely-reveal" data-reveal>
        <div class="framely-card framely-card-interactive p-4 h-100">
            <div class="framely-avatar-fallback mb-3" style="width: 42px; height: 42px;">
                <i class="bi bi-shield-lock"></i>
            </div>
            <h2 class="h6 fw-bold mb-2">Privacy &amp; Safety Controls</h2>
            <p class="text-muted small mb-0">
                Switch between public and private profiles anytime, approve follow requests, block accounts, or export your data.
            </p>
        </div>
    </div>

    <div class="col-md-4 framely-reveal" data-reveal>
        <div class="framely-card framely-card-interactive p-4 h-100">
            <div class="framely-avatar-fallback mb-3" style="width: 42px; height: 42px;">
                <i class="bi bi-compass"></i>
            </div>
            <h2 class="h6 fw-bold mb-2">Discover &amp; Connect</h2>
            <p class="text-muted small mb-0">
                Explore trending tags, search creators instantly, bookmark favorites, and chat in one-to-one threads.
            </p>
        </div>
    </div>
</section>
@endsection
