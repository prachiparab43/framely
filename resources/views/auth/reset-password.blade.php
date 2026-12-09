@extends('layouts.app')

@section('title', 'Choose New Password — Framely')

@section('content')
<div class="row justify-content-center py-2">
    <div class="col-md-7 col-lg-5 framely-3d-stage framely-reveal" data-reveal>
        <div class="framely-card framely-3d-card p-4 p-md-5" data-tilt data-tilt-max="4">
            <div class="text-center mb-4">
                <div class="framely-avatar-fallback mx-auto mb-3" style="width: 48px; height: 48px;">
                    <i class="bi bi-shield-lock fs-5"></i>
                </div>
                <h1 class="h4 fw-bold mb-1">Choose a new password</h1>
                <p class="text-muted small mb-0">Set a strong password for your account</p>
            </div>

            <form method="POST" action="{{ route('password.update') }}" novalidate>
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="mb-3">
                    <label for="email" class="form-label fw-medium small">Email Address</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email', $email) }}"
                        class="form-control @error('email') is-invalid @enderror"
                        autocomplete="email"
                        required
                        autofocus
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-medium small">New Password</label>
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

                <button type="submit" class="btn btn-framely w-100 py-2">Reset Password</button>
            </form>
        </div>
    </div>
</div>
@endsection
