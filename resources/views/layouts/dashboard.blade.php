<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="{{ config('brand.theme_color', '#155EEF') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/images/every-days-tool-favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    @php
        $brandName = \App\Support\Brand::name($siteSettings ?? []);
    @endphp
    <title>@yield('title', 'My Dashboard') — {{ $brandName }}</title>

    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/design-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">
    @livewireStyles
    @stack('styles')
</head>
<body>
@php
    $unreadCount = auth()->user()?->unreadNotifications()->count() ?? 0;
@endphp

<header class="navbar navbar-expand-lg tn-navbar sticky-top py-2">
    <div class="container-fluid px-3 px-lg-4">
        <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none" href="{{ route('dashboard') }}">
            <span class="tn-logo-mark bg-transparent shadow-sm p-0 overflow-hidden">
                <img src="{{ asset('assets/images/every-days-tool-favicon.svg') }}" alt="{{ $brandName }} Logo" width="34" height="34" class="d-block">
            </span>
            <span class="tn-brand-text">{{ $brandName }} Workspace</span>
        </a>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('tools.index') }}" class="btn btn-tn-soft btn-sm d-none d-sm-inline-flex align-items-center gap-1">
                <i data-lucide="grid-2x2" width="14" height="14"></i> All Tools
            </a>
            @if(auth()->user()?->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="btn btn-tn-soft btn-sm d-none d-sm-inline-flex align-items-center gap-1">
                    Admin
                </a>
            @endif
            <button type="button" class="tn-icon-btn" data-theme-toggle aria-label="Toggle color theme">
                <i data-lucide="moon" width="16" height="16"></i>
            </button>
            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">Logout</button>
            </form>
        </div>
    </div>
</header>

<div class="container-fluid">
    <div class="row">
        <aside class="col-lg-2 tn-workspace-sidebar p-3">
            <div class="px-2 pb-3 mb-3 border-bottom small">
                <div class="fw-bold text-truncate mb-1">{{ auth()->user()->name }}</div>
                <span class="tn-badge-free">Free Member</span>
            </div>
            <nav class="nav flex-column gap-1" aria-label="User dashboard navigation">
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                    <i data-lucide="layout-dashboard" width="16" height="16"></i> Overview
                </a>
                <a class="nav-link {{ request()->routeIs('dashboard.favorites*') ? 'active' : '' }}" href="{{ route('dashboard.favorites') }}">
                    <i data-lucide="star" width="16" height="16"></i> Favorite Tools
                </a>
                <a class="nav-link {{ request()->routeIs('dashboard.saved*') ? 'active' : '' }}" href="{{ route('dashboard.saved') }}">
                    <i data-lucide="bookmark" width="16" height="16"></i> Saved Calculations
                </a>
                <a class="nav-link {{ request()->routeIs('dashboard.history*') ? 'active' : '' }}" href="{{ route('dashboard.history') }}">
                    <i data-lucide="history" width="16" height="16"></i> Usage History
                </a>
                <a class="nav-link {{ request()->routeIs('dashboard.exports*') ? 'active' : '' }}" href="{{ route('dashboard.exports') }}">
                    <i data-lucide="download" width="16" height="16"></i> Export History
                </a>
                <a class="nav-link {{ request()->routeIs('dashboard.usage*') ? 'active' : '' }}" href="{{ route('dashboard.usage') }}">
                    <i data-lucide="bar-chart-3" width="16" height="16"></i> Usage Statistics
                </a>
                <a class="nav-link {{ request()->routeIs('dashboard.api-keys*') ? 'active' : '' }}" href="{{ route('dashboard.api-keys') }}">
                    <i data-lucide="key" width="16" height="16"></i> API Keys
                </a>
                <a class="nav-link {{ request()->routeIs('dashboard.notifications*') ? 'active' : '' }}" href="{{ route('dashboard.notifications') }}">
                    <i data-lucide="bell" width="16" height="16"></i> Notifications
                    @if($unreadCount > 0)
                        <span class="badge rounded-pill text-bg-primary ms-auto">{{ $unreadCount }}</span>
                    @endif
                </a>
                <a class="nav-link {{ request()->routeIs('dashboard.profile*') ? 'active' : '' }}" href="{{ route('dashboard.profile') }}">
                    <i data-lucide="user" width="16" height="16"></i> Profile
                </a>
                <a class="nav-link {{ request()->routeIs('dashboard.security*') ? 'active' : '' }}" href="{{ route('dashboard.security') }}">
                    <i data-lucide="shield" width="16" height="16"></i> Account Security
                </a>
                <a class="nav-link {{ request()->routeIs('dashboard.privacy*') ? 'active' : '' }}" href="{{ route('dashboard.privacy') }}">
                    <i data-lucide="lock" width="16" height="16"></i> Privacy &amp; Data
                </a>
            </nav>
        </aside>

        <main class="col-lg-10 p-3 p-md-4">
            @if(! auth()->user()->hasVerifiedEmail())
                <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small rounded-3 border-0 shadow-sm" role="alert">
                    <span>Your email address is not verified yet.</span>
                    <form method="POST" action="{{ route('verification.send') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-dark">Send Verification Email</button>
                    </form>
                </div>
            @endif
            @if(session('status'))
                <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
                    {{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/vendor/lucide/lucide.min.js') }}"></script>
<script src="{{ asset('assets/vendor/animejs/anime.min.js') }}"></script>
<script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
@livewireScripts
<script src="{{ asset('assets/js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
