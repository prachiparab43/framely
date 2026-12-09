@extends('layouts.app')

@section('title', 'Sign Up — Framely')

@section('content')
<div class="row justify-content-center py-2">
    <div class="col-md-7 col-lg-5 framely-3d-stage framely-reveal" data-reveal>
        <div class="framely-card framely-3d-card p-4 p-md-5" data-tilt data-tilt-max="4">
            <div class="text-center mb-4">
                <div class="framely-avatar-fallback mx-auto mb-3" style="width: 48px; height: 48px;">
                    <i class="bi bi-person-plus fs-5"></i>
                </div>
                <h1 class="h3 fw-bold mb-1">Create your account</h1>
                <p class="text-muted small mb-0">Join Framely and set up your profile</p>
            </div>

            <form method="POST" action="{{ route('register') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="name" class="form-label fw-medium small">Full Name</label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        class="form-control @error('name') is-invalid @enderror"
                        autocomplete="name"
                        required
                        autofocus
                    >
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="username" class="form-label fw-medium small">Username</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text">@</span>
                        <input
                            id="username"
                            type="text"
                            name="username"
                            value="{{ old('username') }}"
                            class="form-control @error('username') is-invalid @enderror"
                            autocomplete="username"
                            placeholder="your_handle"
                            required
                        >
                        @error('username')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-text">3–30 characters: lowercase letters, numbers, periods, or underscores.</div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label fw-medium small">Email Address</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="form-control @error('email') is-invalid @enderror"
                        autocomplete="email"
                        required
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-medium small">Password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        autocomplete="new-password"
                        required
                    >
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Minimum 8 characters with uppercase, lowercase, and at least one number.</div>
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label fw-medium small">Confirm Password</label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        class="form-control"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-framely w-100 py-2">Create Account</button>
            </form>

            <hr class="my-4">
            <p class="text-center small text-muted mb-0">
                Already have an account?
                <a href="{{ route('login') }}" class="fw-semibold text-decoration-none">Log in</a>
            </p>
        </div>
    </div>
</div>
@endsection
