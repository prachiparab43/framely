@extends('layouts.app')

@section('title', 'Forgot Password — Framely')

@section('content')
<div class="row justify-content-center py-2">
    <div class="col-md-7 col-lg-5 framely-3d-stage framely-reveal" data-reveal>
        <div class="framely-card framely-3d-card p-4 p-md-5" data-tilt data-tilt-max="4">
            <div class="text-center mb-4">
                <div class="framely-avatar-fallback mx-auto mb-3" style="width: 48px; height: 48px;">
                    <i class="bi bi-key fs-5"></i>
                </div>
                <h1 class="h4 fw-bold mb-1">Reset your password</h1>
                <p class="text-muted small mb-0">
                    Enter your email address and we will send you a password reset link.
                </p>
            </div>

            <form method="POST" action="{{ route('password.email') }}" novalidate>
                @csrf

                <div class="mb-4">
                    <label for="email" class="form-label fw-medium small">Email Address</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="form-control @error('email') is-invalid @enderror"
                        autocomplete="email"
                        required
                        autofocus
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-framely w-100 py-2">Send Reset Link</button>
            </form>

            <hr class="my-4">
            <p class="text-center small text-muted mb-0">
                <a href="{{ route('login') }}" class="text-decoration-none">Back to login</a>
            </p>
        </div>
    </div>
</div>
@endsection
