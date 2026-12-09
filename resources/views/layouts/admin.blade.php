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
    <title>@yield('title', 'Admin Dashboard') — {{ $brandName }}</title>

    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/design-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">
    @livewireStyles
    @stack('styles')
</head>
<body>
<header class="navbar navbar-expand-lg tn-navbar sticky-top py-2">
    <div class="container-fluid px-3 px-lg-4">
        <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none" href="{{ route('admin.dashboard') }}">
            <span class="tn-logo-mark bg-transparent shadow-sm p-0 overflow-hidden">
                <img src="{{ asset('assets/images/every-days-tool-favicon.svg') }}" alt="{{ $brandName }} Logo" width="34" height="34" class="d-block">
            </span>
            <span class="tn-brand-text">{{ $brandName }} Admin</span>
        </a>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('home') }}" class="btn btn-tn-soft btn-sm d-none d-sm-inline-flex align-items-center gap-1">
                <i data-lucide="external-link" width="14" height="14"></i> View Site
            </a>
            <button type="button" class="tn-icon-btn" data-theme-toggle aria-label="Toggle theme">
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
            <nav class="nav flex-column gap-1" aria-label="Admin navigation">
                <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                    <i data-lucide="layout-dashboard" width="17" height="17"></i> Overview
                </a>
                <a class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}">
                    <i data-lucide="folder-tree" width="17" height="17"></i> Categories
                </a>
                <a class="nav-link {{ request()->routeIs('admin.tools.*') ? 'active' : '' }}" href="{{ route('admin.tools.index') }}">
                    <i data-lucide="wrench" width="17" height="17"></i> Tools &amp; Registry
                </a>
                <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                    <i data-lucide="users" width="17" height="17"></i> Users &amp; RBAC
                </a>
                <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">
                    <i data-lucide="settings" width="17" height="17"></i> Settings &amp; Fair-Use
                </a>
                <a class="nav-link {{ request()->routeIs('admin.fair-use.*') ? 'active' : '' }}" href="{{ route('admin.fair-use.index') }}">
                    <i data-lucide="gauge" width="17" height="17"></i> Fair-Use Monitor
                </a>
                <a class="nav-link {{ request()->routeIs('admin.ads.*') ? 'active' : '' }}" href="{{ route('admin.ads.index') }}">
                    <i data-lucide="megaphone" width="17" height="17"></i> Advertisements
                </a>
                <a class="nav-link {{ request()->routeIs('admin.affiliates.*') ? 'active' : '' }}" href="{{ route('admin.affiliates.index') }}">
                    <i data-lucide="handshake" width="17" height="17"></i> Affiliates &amp; Sponsors
                </a>
                <a class="nav-link {{ request()->routeIs('admin.blog.*') ? 'active' : '' }}" href="{{ route('admin.blog.index') }}">
                    <i data-lucide="newspaper" width="17" height="17"></i> Blog &amp; Guides
                </a>
                <a class="nav-link {{ request()->routeIs('admin.seo.*') ? 'active' : '' }}" href="{{ route('admin.seo.index') }}">
                    <i data-lucide="search" width="17" height="17"></i> SEO &amp; Redirects
                </a>
                <a class="nav-link {{ request()->routeIs('admin.pricing.*') ? 'active' : '' }}" href="{{ route('admin.pricing.index') }}">
                    <i data-lucide="coins" width="17" height="17"></i> Provider Pricing
                </a>
                <a class="nav-link {{ request()->routeIs('admin.system.*') ? 'active' : '' }}" href="{{ route('admin.system.index') }}">
                    <i data-lucide="server" width="17" height="17"></i> System &amp; Cache
                </a>
                <a class="nav-link {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}" href="{{ route('admin.audit-logs.index') }}">
                    <i data-lucide="file-text" width="17" height="17"></i> Audit Logs
                </a>
            </nav>
        </aside>

        <main class="col-lg-10 p-3 p-md-4">
            @if(session('status'))
                <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
                    {{ session('status') }}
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
