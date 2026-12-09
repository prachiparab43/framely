@extends('layouts.app')

@section('title', 'Log In — Framely')

@section('content')
<div class="row justify-content-center py-2">
    <div class="col-md-7 col-lg-5 framely-3d-stage framely-reveal" data-reveal>
        <div class="framely-card framely-3d-card p-4 p-md-5" data-tilt data-tilt-max="4">
            <div class="text-center mb-4">
                <div class="framely-avatar-fallback mx-auto mb-3" style="width: 48px; height: 48px;">
                    <i class="bi bi-box-arrow-in-right fs-5"></i>
                </div>
                <h1 class="h3 fw-bold mb-1">Welcome back</h1>
                <p class="text-muted small mb-0">Sign in with your email or username</p>
            </div>

            <form method="POST" action="{{ route('login') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="login" class="form-label fw-medium small">Email or Username</label>
                    <input
                        id="login"
                        type="text"
                        name="login"
                        value="{{ old('login') }}"
                        class="form-control @error('login') is-invalid @enderror"
                        autocomplete="username"
                        required
                        autofocus
                    >
                    @error('login')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <label for="password" class="form-label fw-medium small mb-1">Password</label>
                        <a href="{{ route('password.request') }}" class="small text-decoration-none">Forgot password?</a>
                    </div>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        autocomplete="current-password"
                        required
                    >
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-check mb-4">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        name="remember"
                        id="remember"
                        value="1"
                        {{ old('remember') ? 'checked' : '' }}
                    >
                    <label class="form-check-label small" for="remember">
                        Keep me signed in
                    </label>
                </div>

                <button type="submit" class="btn btn-framely w-100 py-2">Log In</button>
            </form>

            <hr class="my-4">
            <p class="text-center small text-muted mb-0">
                New to Framely?
                <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">Create an account</a>
            </p>
        </div>
    </div>
</div>
@endsection
