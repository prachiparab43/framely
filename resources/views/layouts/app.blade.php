<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'Framely'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php
    $authUser = auth()->user();
    $showAppShell = $authUser && $authUser->hasVerifiedEmail();
@endphp

@if($showAppShell)
    {{-- Desktop Left Sidebar --}}
    <aside class="framely-sidebar d-none d-lg-flex flex-column justify-content-between">
        <div>
            <a href="{{ route('home') }}" class="framely-brand d-inline-flex align-items-center gap-2 fs-4 mb-4 px-2">
                <svg width="28" height="28" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                    <rect x="2" y="2" width="24" height="24" rx="7" stroke="#2563EB" stroke-width="2.5"/>
                    <path d="M9 14H19M14 9V19" stroke="#0EA5E9" stroke-width="2.2" stroke-linecap="round"/>
                    <circle cx="14" cy="14" r="3" fill="#2563EB"/>
                </svg>
                <span>Framely</span>
            </a>

            <nav class="d-flex flex-column gap-1" aria-label="Primary Navigation">
                <a href="{{ route('home') }}" class="framely-nav-link {{ request()->routeIs('home') ? 'active' : '' }}">
                    <i class="bi bi-house-door"></i>
                    <span>Home</span>
                </a>
                <a href="{{ route('explore.index') }}" class="framely-nav-link {{ request()->routeIs('explore.*') ? 'active' : '' }}">
                    <i class="bi bi-compass"></i>
                    <span>Explore</span>
                </a>
                <a href="{{ route('search.index') }}" class="framely-nav-link {{ request()->routeIs('search.*') ? 'active' : '' }}">
                    <i class="bi bi-search"></i>
                    <span>Search</span>
                </a>
                <a href="{{ route('notifications.index') }}" class="framely-nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                    <i class="bi bi-bell"></i>
                    <span class="flex-grow-1">Notifications</span>
                    <span class="badge bg-danger rounded-pill js-unread-notifications-badge {{ ($unreadNotificationsCount ?? 0) > 0 ? '' : 'd-none' }}">
                        {{ ($unreadNotificationsCount ?? 0) > 99 ? '99+' : ($unreadNotificationsCount ?? 0) }}
                    </span>
                </a>
                <a href="{{ route('messages.index') }}" class="framely-nav-link {{ request()->routeIs('messages.*') ? 'active' : '' }}">
                    <i class="bi bi-chat-dots"></i>
                    <span>Messages</span>
                </a>
                <a href="{{ route('posts.create') }}" class="framely-nav-link {{ request()->routeIs('posts.create') ? 'active' : '' }}">
                    <i class="bi bi-plus-square"></i>
                    <span>Create</span>
                </a>
                <a href="{{ route('saved.index') }}" class="framely-nav-link {{ request()->routeIs('saved.*') ? 'active' : '' }}">
                    <i class="bi bi-bookmark"></i>
                    <span>Saved</span>
                </a>
                <a href="{{ route('profile.show', $authUser) }}" class="framely-nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                    <i class="bi bi-person-circle"></i>
                    <span>Profile</span>
                </a>
                <a href="{{ route('settings.index') }}" class="framely-nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                    <i class="bi bi-gear"></i>
                    <span>Settings</span>
                </a>
            </nav>
        </div>

        <div class="border-top pt-3">
            <a href="{{ route('profile.show', $authUser) }}" class="d-flex align-items-center gap-2 px-2 mb-3 text-decoration-none text-dark">
                @if($authUser->profile?->avatar_path)
                    <img src="{{ asset('storage/' . $authUser->profile->avatar_path) }}" alt="{{ $authUser->name }}" class="rounded-circle object-fit-cover border" style="width: 36px; height: 36px;">
                @else
                    <span class="framely-avatar-fallback" style="width: 36px; height: 36px; font-size: 0.85rem;">
                        {{ strtoupper(substr($authUser->name, 0, 1)) }}
                    </span>
                @endif
                <div class="overflow-hidden">
                    <div class="fw-semibold text-truncate small">{{ $authUser->name }}</div>
                    <div class="text-muted text-truncate" style="font-size: 0.78rem;">&#64;{{ $authUser->username }}</div>
                </div>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm w-100 d-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Log Out</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Mobile Top Bar --}}
    <header class="d-lg-none bg-white border-bottom sticky-top px-3 py-2 d-flex align-items-center justify-content-between">
        <a href="{{ route('home') }}" class="framely-brand d-inline-flex align-items-center gap-2 fs-5">
            <svg width="24" height="24" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                <rect x="2" y="2" width="24" height="24" rx="7" stroke="#2563EB" stroke-width="2.5"/>
                <circle cx="14" cy="14" r="3.5" fill="#2563EB"/>
            </svg>
            <span>Framely</span>
        </a>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('settings.index') }}" class="btn btn-sm btn-outline-secondary" aria-label="Settings">
                <i class="bi bi-gear"></i>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-secondary">Log Out</button>
            </form>
        </div>
    </header>

    {{-- Main Workspace --}}
    <main class="framely-main-with-sidebar py-4">
        <div class="container">
            @include('partials.alerts')
            <div class="row justify-content-center g-4">
                <div class="col-12 @hasSection('right_panel') col-xl-8 @else col-xl-10 @endif">
                    @yield('content')
                </div>
                @hasSection('right_panel')
                    <div class="col-xl-4 d-none d-xl-block">
                        @yield('right_panel')
                    </div>
                @endif
            </div>
        </div>
    </main>

    {{-- Mobile Bottom Navigation --}}
    <nav class="framely-mobile-bottom-nav d-lg-none fixed-bottom py-2" aria-label="Mobile Navigation">
        <div class="d-flex justify-content-around align-items-center">
            <a href="{{ route('home') }}" class="text-dark fs-5"><i class="bi bi-house-door-fill"></i></a>
            <a href="{{ route('search.index') }}" class="text-dark fs-5"><i class="bi bi-search"></i></a>
            <a href="{{ route('explore.index') }}" class="text-dark fs-5"><i class="bi bi-compass"></i></a>
            <a href="{{ route('posts.create') }}" class="text-primary fs-5"><i class="bi bi-plus-square"></i></a>
            <a href="{{ route('notifications.index') }}" class="text-dark fs-5 position-relative">
                <i class="bi bi-bell"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger js-unread-notifications-badge {{ ($unreadNotificationsCount ?? 0) > 0 ? '' : 'd-none' }}" style="font-size: 0.6rem;">
                    {{ ($unreadNotificationsCount ?? 0) > 99 ? '99+' : ($unreadNotificationsCount ?? 0) }}
                </span>
            </a>
            <a href="{{ route('messages.index') }}" class="text-dark fs-5"><i class="bi bi-chat-dots"></i></a>
            <a href="{{ route('profile.show', $authUser) }}" class="text-dark fs-5"><i class="bi bi-person-circle"></i></a>
        </div>
    </nav>

    @include('partials.report-modal')
@else
    <header class="bg-white border-bottom py-3">
        <div class="container d-flex align-items-center justify-content-between">
            <a href="{{ route('landing') }}" class="framely-brand d-inline-flex align-items-center gap-2 fs-4">
                <svg width="26" height="26" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                    <rect x="2" y="2" width="24" height="24" rx="7" stroke="#2563EB" stroke-width="2.5"/>
                    <path d="M9 14H19M14 9V19" stroke="#0EA5E9" stroke-width="2.2" stroke-linecap="round"/>
                    <circle cx="14" cy="14" r="3" fill="#2563EB"/>
                </svg>
                <span>Framely</span>
            </a>
            <div class="d-flex align-items-center gap-2">
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary btn-sm">Log Out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-sm">Log In</a>
                    <a href="{{ route('register') }}" class="btn btn-framely btn-sm">Sign Up</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="py-5">
        <div class="container">
            @include('partials.alerts')
            @yield('content')
        </div>
    </main>
@endif
</body>
</html>
