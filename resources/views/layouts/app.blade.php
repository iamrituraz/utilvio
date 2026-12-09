<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-seo-meta :meta="$seoMeta ?? []" />

    <link href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/design-tokens.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/components.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/frontend.css') }}" rel="stylesheet">
    @livewireStyles
    @stack('head')
</head>
<body class="d-flex flex-column min-vh-100">
    @php
        $brandName = \App\Support\Brand::name($siteSettings ?? []);
    @endphp

    <header class="tn-navbar sticky-top">
        <nav class="navbar navbar-expand-xl py-2" aria-label="Primary navigation">
            <div class="container">
                <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none me-xl-4" href="{{ route('home') }}">
                    <span class="tn-logo-mark bg-transparent shadow-sm p-0 overflow-hidden">
                        <img src="{{ asset('assets/images/every-days-tool-favicon.svg') }}" alt="{{ $brandName }} Logo" width="34" height="34" class="d-block">
                    </span>
                    <span class="tn-brand-text">{{ $brandName }}</span>
                </a>

                <div class="d-flex align-items-center gap-2 d-xl-none">
                    <a href="{{ route('tools.index') }}" class="tn-icon-btn" aria-label="Search tools">
                        <i data-lucide="search" width="17" height="17"></i>
                    </a>
                    <button type="button" class="tn-icon-btn" data-theme-toggle aria-label="Toggle color theme">
                        <i data-lucide="moon" width="17" height="17"></i>
                    </button>
                    <button class="navbar-toggler border-0 shadow-none p-1" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                </div>

                <div class="collapse navbar-collapse" id="mainNavbar">
                    <ul class="navbar-nav mx-auto align-items-xl-center gap-xl-1 py-2 py-xl-0">
                        <li class="nav-item">
                            <a class="nav-link tn-nav-link d-inline-flex align-items-center gap-1 {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">
                                <i data-lucide="home" width="15" height="15" class="text-primary"></i>
                                Home
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link tn-nav-link dropdown-toggle d-inline-flex align-items-center gap-1 {{ request()->routeIs('tools.*') || request()->routeIs('categories.*') ? 'active' : '' }}" href="{{ route('tools.index') }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i data-lucide="layout-grid" width="15" height="15" class="text-primary"></i>
                                All Tools
                            </a>
                            <ul class="dropdown-menu border shadow-sm rounded-3 p-2" style="min-width: 230px;">
                                <li><a class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" href="{{ route('tools.index') }}"><i data-lucide="compass" width="15" height="15" class="text-primary"></i> Explore All Tools</a></li>
                                <li><a class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" href="{{ route('categories.index') }}"><i data-lucide="layers" width="15" height="15" class="text-primary"></i> Browse Categories</a></li>
                                <li><hr class="dropdown-divider my-1"></li>
                                <li><a class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" href="{{ route('landing.calculators') }}"><i data-lucide="calculator" width="15" height="15" class="text-primary"></i> Calculators</a></li>
                                <li><a class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" href="{{ route('landing.ai') }}"><i data-lucide="sparkles" width="15" height="15" class="text-primary"></i> AI &amp; LLM Tools</a></li>
                                <li><a class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" href="{{ route('landing.developer') }}"><i data-lucide="code-2" width="15" height="15" class="text-primary"></i> Developer Utilities</a></li>
                                <li><a class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" href="{{ route('landing.business') }}"><i data-lucide="briefcase" width="15" height="15" class="text-primary"></i> Business &amp; E-commerce</a></li>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link tn-nav-link {{ request()->routeIs('landing.calculators') ? 'active' : '' }}" href="{{ route('landing.calculators') }}">
                                <i data-lucide="calculator" width="15" height="15" class="text-primary"></i>
                                Calculators
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link tn-nav-link {{ request()->routeIs('landing.ai') ? 'active' : '' }}" href="{{ route('landing.ai') }}">
                                <i data-lucide="sparkles" width="15" height="15" class="text-primary"></i>
                                AI Tools
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link tn-nav-link {{ request()->routeIs('landing.developer') ? 'active' : '' }}" href="{{ route('landing.developer') }}">
                                <i data-lucide="code-2" width="15" height="15" class="text-primary"></i>
                                Developer
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link tn-nav-link {{ request()->routeIs('landing.business') ? 'active' : '' }}" href="{{ route('landing.business') }}">
                                <i data-lucide="briefcase" width="15" height="15" class="text-primary"></i>
                                Business
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link tn-nav-link dropdown-toggle d-inline-flex align-items-center gap-1 {{ request()->routeIs('landing.creator') || request()->routeIs('landing.seo') || request()->routeIs('landing.india') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i data-lucide="layers" width="15" height="15" class="text-primary"></i>
                                More
                            </a>
                            <ul class="dropdown-menu border shadow-sm rounded-3 p-2" style="min-width: 220px;">
                                <li><a class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" href="{{ route('landing.creator') }}"><i data-lucide="video" width="15" height="15" class="text-primary"></i> Creator Economy</a></li>
                                <li><a class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" href="{{ route('landing.seo') }}"><i data-lucide="search" width="15" height="15" class="text-primary"></i> SEO &amp; Website Tools</a></li>
                                <li><a class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" href="{{ route('landing.india') }}"><i data-lucide="landmark" width="15" height="15" class="text-primary"></i> India Calculators</a></li>
                                <li><hr class="dropdown-divider my-1"></li>
                                <li><a class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" href="{{ route('pages.about') }}"><i data-lucide="info" width="15" height="15" class="text-primary"></i> About Us</a></li>
                                <li><a class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" href="{{ route('pages.contact') }}"><i data-lucide="mail" width="15" height="15" class="text-primary"></i> Contact</a></li>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link tn-nav-link d-inline-flex align-items-center gap-1 {{ request()->routeIs('blog.*') ? 'active' : '' }}" href="{{ route('blog.index') }}">
                                <i data-lucide="book-open" width="15" height="15" class="text-primary"></i>
                                Blog
                            </a>
                        </li>
                    </ul>

                    <div class="d-flex flex-wrap align-items-center gap-2 pt-2 pt-xl-0">
                        <a href="{{ route('tools.index') }}" class="tn-icon-btn d-none d-xl-inline-flex" aria-label="Search tools" title="Search all tools">
                            <i data-lucide="search" width="17" height="17"></i>
                        </a>
                        <button type="button" class="tn-icon-btn d-none d-xl-inline-flex" data-theme-toggle aria-label="Toggle color theme" title="Switch light or dark theme">
                            <i data-lucide="moon" width="17" height="17"></i>
                        </button>
                        @auth
                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="btn btn-tn-soft btn-sm d-inline-flex align-items-center gap-1">
                                    <i data-lucide="shield-check" width="14" height="14"></i> Admin
                                </a>
                            @endif
                            <a href="{{ route('dashboard') }}" class="btn btn-tn-primary btn-sm d-inline-flex align-items-center gap-1">
                                <i data-lucide="layout-dashboard" width="14" height="14"></i> Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-tn-soft btn-sm d-inline-flex align-items-center gap-1">
                                <i data-lucide="log-in" width="14" height="14"></i> Sign In
                            </a>
                            <a href="{{ route('register') }}" class="btn btn-tn-primary btn-sm d-inline-flex align-items-center gap-1">
                                <i data-lucide="user-plus" width="14" height="14"></i> Get Started
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </nav>
    </header>

    @if(!View::hasSection('skip_global_ads'))
        <div class="container">
            <x-ad-slot placement="header" />
        </div>
    @endif

    <main class="flex-grow-1">
        @if(session('status'))
            <div class="container mt-3">
                <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
                    {{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif
        @if(session('error'))
            <div class="container mt-3">
                <div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    @if(!View::hasSection('skip_global_ads'))
        <div class="container">
            <x-ad-slot placement="footer" />
        </div>
    @endif

    <footer class="tn-footer pt-5 pb-4 mt-5">
        <div class="container">
            <div class="row g-4 pb-4 border-bottom">
                <div class="col-lg-3 col-md-6">
                    <a class="d-inline-flex align-items-center gap-2 text-decoration-none mb-3" href="{{ route('home') }}">
                        <span class="tn-logo-mark bg-transparent shadow-sm p-0 overflow-hidden">
                            <img src="{{ asset('assets/images/every-days-tool-favicon.svg') }}" alt="{{ $brandName }} Logo" width="34" height="34" class="d-block">
                        </span>
                        <span class="tn-brand-text">{{ $brandName }}</span>
                    </a>
                    <p class="small text-body-secondary mb-3" style="max-width: 260px;">
                        Every Tool You Need, Every Day. Free online calculators, AI utilities, PDF tools, image converters, and developer utilities.
                    </p>
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ route('tools.index') }}" class="tn-icon-btn" aria-label="All Tools"><i data-lucide="grid-2x2" width="16" height="16"></i></a>
                        <a href="{{ route('blog.index') }}" class="tn-icon-btn" aria-label="Guides & Blog"><i data-lucide="book-open" width="16" height="16"></i></a>
                        <a href="{{ route('pages.contact') }}" class="tn-icon-btn" aria-label="Contact"><i data-lucide="mail" width="16" height="16"></i></a>
                        <a href="{{ route('sitemap') }}" class="tn-icon-btn" aria-label="Sitemap"><i data-lucide="globe" width="16" height="16"></i></a>
                    </div>
                </div>

                <div class="col-6 col-lg-2 col-md-3">
                    <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><i data-lucide="wrench" width="15" height="15" class="text-primary"></i> Tools</h2>
                    <ul class="list-unstyled d-grid gap-2 small">
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('tools.index') }}"><i data-lucide="compass" width="13" height="13"></i> All Tools</a></li>
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('landing.calculators') }}"><i data-lucide="calculator" width="13" height="13"></i> Calculators</a></li>
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('landing.ai') }}"><i data-lucide="sparkles" width="13" height="13"></i> AI Tools</a></li>
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('landing.india') }}"><i data-lucide="landmark" width="13" height="13"></i> India Calculators</a></li>
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('categories.index') }}"><i data-lucide="layers" width="13" height="13"></i> Tool Directory</a></li>
                    </ul>
                </div>

                <div class="col-6 col-lg-2 col-md-3">
                    <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><i data-lucide="layers" width="15" height="15" class="text-primary"></i> Categories</h2>
                    <ul class="list-unstyled d-grid gap-2 small">
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('landing.developer') }}"><i data-lucide="code-2" width="13" height="13"></i> Developer Tools</a></li>
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('landing.business') }}"><i data-lucide="briefcase" width="13" height="13"></i> Business Tools</a></li>
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('landing.seo') }}"><i data-lucide="search" width="13" height="13"></i> SEO Tools</a></li>
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('landing.creator') }}"><i data-lucide="video" width="13" height="13"></i> Creator Economy</a></li>
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('categories.index') }}"><i data-lucide="grid-2x2" width="13" height="13"></i> More Categories</a></li>
                    </ul>
                </div>

                <div class="col-6 col-lg-2 col-md-6">
                    <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><i data-lucide="building-2" width="15" height="15" class="text-primary"></i> Company</h2>
                    <ul class="list-unstyled d-grid gap-2 small">
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('pages.about') }}"><i data-lucide="info" width="13" height="13"></i> About Us</a></li>
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('blog.index') }}"><i data-lucide="book-open" width="13" height="13"></i> Blog &amp; Guides</a></li>
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('pages.contact') }}"><i data-lucide="mail" width="13" height="13"></i> Contact</a></li>
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('home') }}#faq"><i data-lucide="help-circle" width="13" height="13"></i> FAQs</a></li>
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('pages.privacy') }}"><i data-lucide="shield" width="13" height="13"></i> Privacy Policy</a></li>
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('pages.terms') }}"><i data-lucide="file-text" width="13" height="13"></i> Terms of Service</a></li>
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('pages.disclaimer') }}"><i data-lucide="alert-triangle" width="13" height="13"></i> Disclaimer</a></li>
                        <li><a class="d-inline-flex align-items-center gap-2" href="{{ route('pages.cookies') }}"><i data-lucide="sliders" width="13" height="13"></i> Cookie Policy</a></li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-6">
                    <h2 class="h6 fw-bold mb-2 d-flex align-items-center gap-2"><i data-lucide="bell-ring" width="15" height="15" class="text-primary"></i> Stay Updated</h2>
                    <p class="small text-body-secondary mb-3">
                        Get notified about newly added free tools, calculators, and guides.
                    </p>
                    <form action="{{ route('pages.contact') }}" method="get" class="d-flex gap-2">
                        <input type="email" name="email" class="form-control form-control-sm tn-input" placeholder="Enter your email" aria-label="Email address">
                        <button type="submit" class="btn btn-tn-primary btn-sm px-3" aria-label="Subscribe">
                            <i data-lucide="send" width="15" height="15"></i>
                        </button>
                    </form>
                </div>
            </div>

            <div class="pt-3 d-flex flex-wrap justify-content-between align-items-center gap-2 small text-body-secondary">
                <div>&copy; {{ date('Y') }} {{ $brandName }}. Every Tool You Need, Every Day.</div>
                <div class="d-flex flex-wrap gap-3">
                    <a href="{{ route('pages.privacy') }}">Privacy Policy</a>
                    <a href="{{ route('pages.terms') }}">Terms of Service</a>
                    <a href="{{ route('pages.disclaimer') }}">Disclaimer</a>
                    <a href="{{ route('pages.cookies') }}">Cookie Policy</a>
                    <a href="{{ route('sitemap') }}">Sitemap</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/lucide/lucide.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/animejs/anime.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
    @livewireScripts
    <script src="{{ asset('assets/js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
