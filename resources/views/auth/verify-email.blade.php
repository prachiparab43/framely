@extends('layouts.app')

@section('title', 'Verify Email — Framely')

@section('content')
<div class="row justify-content-center py-2">
    <div class="col-md-8 col-lg-6 framely-reveal" data-reveal>
        <div class="framely-card p-4 p-md-5 text-center">
            <div class="framely-avatar-fallback mx-auto mb-3" style="width: 56px; height: 56px;">
                <i class="bi bi-envelope-check fs-4"></i>
            </div>
            <h1 class="h4 fw-bold mb-2">Verify your email address</h1>
            <p class="text-muted small mb-4">
                Before continuing, please check your inbox (or <code>storage/logs/laravel.log</code> when using the local log mailer) for a verification link sent to
                <strong class="text-white">{{ auth()->user()->email }}</strong>.
            </p>

            @if(session('status') === 'verification-link-sent')
                <div class="alert alert-info small">
                    A fresh verification link has been sent to your email address.
                </div>
            @endif

            <div class="d-flex flex-wrap justify-content-center gap-2">
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="btn btn-framely">Resend Verification Email</button>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-light opacity-75">Log Out</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
