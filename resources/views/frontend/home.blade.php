@extends('layouts.app')

@section('content')
    {{-- Section 1: Hero --}}
    <section class="tn-hero py-5 py-lg-6">
        {{-- Floating decorative illustrations matching Reference Images 1-3 --}}
        <div class="tn-float-widget tn-float-a d-none d-xl-flex" style="top: 16%; left: 6%;">
            <span class="tn-icon-tile tn-tint-blue" style="width: 40px; height: 40px; border-radius: 11px;">
                <x-illust-icon icon="calculator" slug="calculator" :size="24" alt="Calculator tools" />
            </span>
            <div>
                <div class="fw-bold small">Calculator</div>
                <div class="text-body-secondary" style="font-size: 0.7rem;">Instant math</div>
            </div>
        </div>

        <div class="tn-float-widget tn-float-a d-none d-xl-flex" style="bottom: 16%; left: 4%; animation-delay: -1.8s;">
            <span class="tn-icon-tile tn-tint-indigo" style="width: 42px; height: 42px; border-radius: 11px;">
                <x-illust-icon icon="code-2" category="developer-tools" :size="24" alt="Developer suite" />
            </span>
            <div>
                <div class="fw-bold small">&lt;/&gt; Dev Suite</div>
                <div class="text-body-secondary" style="font-size: 0.7rem;">JSON, Regex, JWT</div>
            </div>
        </div>

        <div class="tn-float-widget tn-float-b d-none d-xl-flex" style="top: 18%; right: 6%;">
            <span class="tn-icon-tile tn-tint-purple" style="width: 40px; height: 40px; border-radius: 11px;">
                <x-illust-icon icon="bot" category="ai-tools" :size="24" alt="AI utilities" />
            </span>
            <div>
                <div class="fw-bold small">AI Utilities</div>
                <div class="text-body-secondary" style="font-size: 0.7rem;">LLM &amp; Token tools</div>
            </div>
        </div>

        <div class="tn-float-widget tn-float-b d-none d-xl-flex" style="bottom: 18%; right: 5%; animation-delay: -2.4s;">
            <span class="tn-icon-tile tn-tint-rose" style="width: 40px; height: 40px; border-radius: 11px;">
                <x-illust-icon icon="file-text" slug="pdf" :size="24" alt="PDF and document exports" />
            </span>
            <div>
                <div class="fw-bold small">PDF &amp; Exports</div>
                <div class="text-body-secondary" style="font-size: 0.7rem;">CSV, JSON, PDF</div>
            </div>
        </div>

        <div class="container position-relative" style="z-index: 2;">
            <div class="mx-auto text-center" style="max-width: 780px;">
                <div class="tn-hero-pill mb-3 tf-hero-animate">
                    <i data-lucide="zap" width="14" height="14"></i>
                    <span>ALL-IN-ONE ONLINE TOOLS PLATFORM</span>
                </div>

                <h1 class="display-5 fw-bold mb-3 tf-hero-animate" style="letter-spacing: -0.03em; line-height: 1.15;">
                    Every Tool You Need, <span class="tn-hero-accent">Every Day.</span>
                </h1>

                <p class="lead text-body-secondary mb-4 tf-hero-animate" style="font-size: 1.08rem;">
                    Your Complete Online Toolkit for Work, Study and Everyday Tasks — Every Days Tool brings together powerful online calculators, AI-powered utilities, PDF tools, image converters, developer resources and productivity solutions.
                </p>

                <form action="{{ route('tools.index') }}" method="get" class="tn-hero-search-wrap mb-3 tf-hero-animate" role="search">
                    <div class="tn-search-input-group d-flex align-items-center flex-grow-1 min-w-0">
                        <span class="ps-3 text-body-secondary d-inline-flex align-items-center flex-shrink-0">
                            <i data-lucide="search" width="19" height="19"></i>
                        </span>
                        <input
                            type="search"
                            name="q"
                            class="form-control"
                            placeholder="What do you want to do today?"
                            aria-label="Search all free tools"
                        >
                    </div>
                    <button type="submit" class="btn btn-tn-primary px-4">
                        Search
                    </button>
                </form>

                <div class="d-flex flex-wrap justify-content-center align-items-center gap-2 mb-4 tf-hero-animate">
                    <span class="small text-body-secondary me-1">Popular searches:</span>
                    @foreach([
                        ['label' => 'Percentage Calculator', 'q' => 'percentage', 'icon' => 'percent'],
                        ['label' => 'EMI Calculator', 'q' => 'emi', 'icon' => 'landmark'],
                        ['label' => 'JSON Formatter', 'q' => 'json', 'icon' => 'braces'],
                        ['label' => 'AI Token Counter', 'q' => 'token', 'icon' => 'cpu'],
                        ['label' => 'Marketplace Fee', 'q' => 'marketplace', 'icon' => 'shopping-bag'],
                    ] as $tag)
                        <a href="{{ route('tools.index', ['q' => $tag['q']]) }}" class="tn-filter-pill py-1 px-3" style="font-size: 0.78rem;">
                            <i data-lucide="{{ $tag['icon'] }}" width="13" height="13"></i>
                            {{ $tag['label'] }}
                        </a>
                    @endforeach
                </div>

                <div class="d-flex flex-wrap justify-content-center gap-2 tf-hero-animate">
                    <a href="{{ route('tools.index') }}" class="btn btn-tn-primary px-4 d-inline-flex align-items-center gap-2">
                        <i data-lucide="compass" width="16" height="16"></i> Explore All Tools
                    </a>
                    <a href="{{ route('categories.index') }}" class="btn btn-tn-soft px-4 d-inline-flex align-items-center gap-2">
                        <i data-lucide="layers" width="16" height="16"></i> Browse Categories
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 2: Platform Statistics --}}
    <section class="py-4 border-bottom bg-body">
        <div class="container">
            <div class="row g-3">
                <div class="col-6 col-lg-3">
                    <div class="tn-stat-card h-100">
                        <div class="tn-icon-tile tn-tint-blue flex-shrink-0">
                            <i data-lucide="wrench" width="20" height="20"></i>
                        </div>
                        <div>
                            <div class="fw-bold fs-5 lh-1 mb-1">{{ $totalPublishedTools }}+</div>
                            <div class="small text-body-secondary">Online Tools</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="tn-stat-card h-100">
                        <div class="tn-icon-tile tn-tint-emerald flex-shrink-0">
                            <i data-lucide="infinity" width="20" height="20"></i>
                        </div>
                        <div>
                            <div class="fw-bold fs-5 lh-1 mb-1">100% Free</div>
                            <div class="small text-body-secondary">No Registration</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="tn-stat-card h-100">
                        <div class="tn-icon-tile tn-tint-purple flex-shrink-0">
                            <i data-lucide="layers" width="20" height="20"></i>
                        </div>
                        <div>
                            <div class="fw-bold fs-5 lh-1 mb-1">{{ $categories->count() }} Categories</div>
                            <div class="small text-body-secondary">Organized Workflows</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="tn-stat-card h-100">
                        <div class="tn-icon-tile tn-tint-amber flex-shrink-0">
                            <i data-lucide="monitor-smartphone" width="20" height="20"></i>
                        </div>
                        <div>
                            <div class="fw-bold fs-5 lh-1 mb-1">All Devices</div>
                            <div class="small text-body-secondary">Mobile, Tablet &amp; Desktop</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 3: Explore Tool Categories --}}
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-4">
                <h2 class="h3 fw-bold mb-1 d-inline-flex align-items-center gap-2">
                    <span class="tn-icon-tile tn-tint-blue" style="width: 34px; height: 34px; border-radius: 9px;">
                        <i data-lucide="layers" width="17" height="17"></i>
                    </span>
                    <span>Explore Tool Categories</span>
                </h2>
                <p class="text-body-secondary mb-0">Discover a wide range of free, practical utilities organized by workflow.</p>
            </div>
            <div class="row g-3 g-md-4 row-cols-1 row-cols-md-2 row-cols-lg-3">
                @foreach($categories as $category)
                    <div class="col">
                        <x-category-card :category="$category" />
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Section 4: Popular Tools --}}
    @if($popularTools->isNotEmpty())
        <section class="py-5 bg-body-tertiary border-top border-bottom">
            <div class="container">
                <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
                    <div>
                        <h2 class="h3 fw-bold mb-1 d-flex align-items-center gap-2">
                            <span class="tn-icon-tile tn-tint-amber" style="width: 34px; height: 34px; border-radius: 9px;">
                                <i data-lucide="flame" width="17" height="17"></i>
                            </span>
                            <span>Popular Tools</span>
                        </h2>
                        <p class="text-body-secondary mb-0">Most used and trusted free utilities across the platform.</p>
                    </div>
                    <a href="{{ route('tools.index') }}" class="btn btn-tn-soft btn-sm">
                        View All Tools <i data-lucide="arrow-right" width="14" height="14"></i>
                    </a>
                </div>
                <div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-lg-4">
                    @foreach($popularTools->take(8) as $tool)
                        <div class="col">
                            <x-tool-card :tool="$tool" />
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Free-First Promotional Banner (Replacing any Pro Promo) --}}
    <section class="py-4">
        <div class="container">
            <div class="tn-promo-banner p-4 p-md-5 d-flex flex-wrap align-items-center justify-content-between gap-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-4 bg-white bg-opacity-25 p-3 d-none d-sm-inline-flex">
                        <i data-lucide="rocket" width="32" height="32"></i>
                    </div>
                    <div>
                        <h2 class="h4 fw-bold mb-1 text-white">All Your Tools in One Platform</h2>
                        <p class="mb-0 text-white" style="max-width: 520px; opacity: 0.96;">
                            {{ $totalPublishedTools }}+ free tools, calculators, AI utilities, and developer tools for students, professionals, and businesses — no paywalls ever.
                        </p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <img src="{{ asset('assets/images/hero-toolkit.svg') }}" alt="Every Days Tool All-in-One Digital Toolkit Preview" width="160" height="105" class="rounded-3 shadow-sm d-none d-lg-block tn-visual-float" style="object-fit: cover;">
                    <a href="{{ route('tools.index') }}" class="btn btn-light fw-semibold px-4 py-2 text-primary rounded-3 d-inline-flex align-items-center gap-1">
                        Explore All Tools <i data-lucide="arrow-right" width="16" height="16"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 5 & 6: Trending & Recently Added Tools --}}
    @if($trendingTools->isNotEmpty() || $newTools->isNotEmpty())
        <section class="py-5">
            <div class="container">
                <div class="row g-4">
                    @if($trendingTools->isNotEmpty())
                        <div class="col-lg-6">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h2 class="h4 fw-bold mb-0 d-flex align-items-center gap-2">
                                        <span class="tn-icon-tile tn-tint-rose" style="width: 30px; height: 30px; border-radius: 8px;">
                                            <i data-lucide="trending-up" width="16" height="16"></i>
                                        </span>
                                        <span>Trending Tools</span>
                                    </h2>
                                    <p class="small text-body-secondary mb-0">Rising in usage based on real platform activity.</p>
                                </div>
                                <a href="{{ route('tools.index') }}" class="small fw-semibold text-decoration-none">Browse all &rarr;</a>
                            </div>
                            <div class="row g-3 row-cols-1 row-cols-sm-2">
                                @foreach($trendingTools->take(4) as $tool)
                                    <div class="col"><x-tool-card :tool="$tool" /></div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($newTools->isNotEmpty())
                        <div class="col-lg-6">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h2 class="h4 fw-bold mb-0 d-flex align-items-center gap-2">
                                        <span class="tn-icon-tile tn-tint-indigo" style="width: 30px; height: 30px; border-radius: 8px;">
                                            <i data-lucide="sparkles" width="16" height="16"></i>
                                        </span>
                                        <span>Recently Added Tools</span>
                                    </h2>
                                    <p class="small text-body-secondary mb-0">Newly published free calculators and utilities.</p>
                                </div>
                                <a href="{{ route('tools.index') }}" class="small fw-semibold text-decoration-none">Browse all &rarr;</a>
                            </div>
                            <div class="row g-3 row-cols-1 row-cols-sm-2">
                                @foreach($newTools->take(4) as $tool)
                                    <div class="col"><x-tool-card :tool="$tool" /></div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- Section 7-10: Featured Calculators, Developer, AI & Business Sections --}}
    <section class="py-5 bg-body-tertiary border-top border-bottom" x-data="{ activeTab: 'calculators' }">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h2 class="h3 fw-bold mb-1 d-flex align-items-center gap-2">
                        <span class="tn-icon-tile tn-tint-purple" style="width: 34px; height: 34px; border-radius: 9px;">
                            <i data-lucide="sliders" width="17" height="17"></i>
                        </span>
                        <span>Specialized Toolkits</span>
                    </h2>
                    <p class="text-body-secondary mb-0">Switch between calculators, AI utilities, developer tools, and business models.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="tn-filter-pill" :class="{ 'active': activeTab === 'calculators' }" @click="activeTab = 'calculators'">
                        <i data-lucide="calculator" width="15" height="15"></i> Featured Calculators
                    </button>
                    <button type="button" class="tn-filter-pill" :class="{ 'active': activeTab === 'ai' }" @click="activeTab = 'ai'">
                        <i data-lucide="sparkles" width="15" height="15"></i> AI Tools
                    </button>
                    <button type="button" class="tn-filter-pill" :class="{ 'active': activeTab === 'developer' }" @click="activeTab = 'developer'">
                        <i data-lucide="code-2" width="15" height="15"></i> Developer Tools
                    </button>
                    <button type="button" class="tn-filter-pill" :class="{ 'active': activeTab === 'business' }" @click="activeTab = 'business'">
                        <i data-lucide="briefcase" width="15" height="15"></i> Business &amp; Creator
                    </button>
                </div>
            </div>

            <div x-show="activeTab === 'calculators'">
                <div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-lg-4">
                    @foreach($featuredCalculators->take(8) as $tool)
                        <div class="col"><x-tool-card :tool="$tool" /></div>
                    @endforeach
                </div>
            </div>

            <div x-show="activeTab === 'ai'" x-cloak>
                <div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-lg-4">
                    @foreach($aiTools->take(8) as $tool)
                        <div class="col"><x-tool-card :tool="$tool" /></div>
                    @endforeach
                </div>
            </div>

            <div x-show="activeTab === 'developer'" x-cloak>
                <div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-lg-4">
                    @foreach($developerTools->take(8) as $tool)
                        <div class="col"><x-tool-card :tool="$tool" /></div>
                    @endforeach
                </div>
            </div>

            <div x-show="activeTab === 'business'" x-cloak>
                <div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-lg-4">
                    @foreach($businessTools->merge($creatorTools)->take(8) as $tool)
                        <div class="col"><x-tool-card :tool="$tool" /></div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Section 11 & 12: Why Choose Every Days Tool & How It Works --}}
    <section class="py-5">
        <div class="container">
            <div class="row g-4 align-items-stretch">
                <div class="col-lg-7">
                    <h2 class="h3 fw-bold mb-1 d-flex align-items-center gap-2">
                        <span class="tn-icon-tile tn-tint-emerald" style="width: 34px; height: 34px; border-radius: 9px;">
                            <i data-lucide="award" width="17" height="17"></i>
                        </span>
                        <span>Why Choose Every Days Tool?</span>
                    </h2>
                    <p class="text-body-secondary mb-4">Built as a fast, free-first platform with zero paywalls.</p>
                    <div class="row g-3">
                        @foreach([
                            ['icon' => 'gift', 'tint' => 'tn-tint-blue', 'title' => '100% Free to Use', 'desc' => 'Every calculator, converter, and utility is open without paid tiers.'],
                            ['icon' => 'user-check', 'tint' => 'tn-tint-emerald', 'title' => 'No Mandatory Registration', 'desc' => 'Run any tool immediately as a guest, or create a free account to save history.'],
                            ['icon' => 'zap', 'tint' => 'tn-tint-amber', 'title' => 'Fast Processing', 'desc' => 'Lightweight server and browser execution designed for instant results.'],
                            ['icon' => 'shield-check', 'tint' => 'tn-tint-purple', 'title' => 'Privacy-First Handling', 'desc' => 'Clean session handling with transparent data controls and no paywall tracking.'],
                            ['icon' => 'grid-2x2', 'tint' => 'tn-tint-indigo', 'title' => 'Multiple Categories', 'desc' => 'AI, Developer, Business, Finance, Solar, SEO, and India-specific calculators.'],
                            ['icon' => 'smartphone', 'tint' => 'tn-tint-rose', 'title' => 'Works Across Devices', 'desc' => 'Responsive layouts optimized for desktop, tablet, and mobile browsers.'],
                        ] as $feature)
                            <div class="col-sm-6">
                                <div class="tn-card p-3 h-100 d-flex gap-3 align-items-start">
                                    <span class="tn-icon-tile {{ $feature['tint'] }}" style="width: 40px; height: 40px; border-radius: 10px;">
                                        <i data-lucide="{{ $feature['icon'] }}" width="18" height="18"></i>
                                    </span>
                                    <div>
                                        <h3 class="h6 fw-bold mb-1">{{ $feature['title'] }}</h3>
                                        <p class="small text-body-secondary mb-0">{{ $feature['desc'] }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="tn-card p-4 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <h2 class="h4 fw-bold mb-1 d-flex align-items-center gap-2">
                                <span class="tn-icon-tile tn-tint-blue" style="width: 32px; height: 32px; border-radius: 9px;">
                                    <i data-lucide="list-checks" width="16" height="16"></i>
                                </span>
                                <span>How It Works</span>
                            </h2>
                            <p class="small text-body-secondary mb-4">Get from question to verified output in seconds.</p>
                            <div class="mb-3 rounded-3 overflow-hidden border">
                                <img src="{{ asset('assets/images/how-it-works.svg') }}" alt="Input, compute, and export workflow on Every Days Tool" width="480" height="190" class="img-fluid w-100">
                            </div>
                            <div class="d-grid gap-3">
                                <div class="d-flex gap-3 align-items-start">
                                    <span class="tn-step-badge">1</span>
                                    <div>
                                        <h3 class="h6 fw-bold mb-1">Find your tool</h3>
                                        <p class="small text-body-secondary mb-0">Use the search bar or browse categories to pick the exact calculator or utility you need.</p>
                                    </div>
                                </div>
                                <div class="d-flex gap-3 align-items-start">
                                    <span class="tn-step-badge">2</span>
                                    <div>
                                        <h3 class="h6 fw-bold mb-1">Enter your information</h3>
                                        <p class="small text-body-secondary mb-0">Fill in clean input fields or load a sample example with one click.</p>
                                    </div>
                                </div>
                                <div class="d-flex gap-3 align-items-start">
                                    <span class="tn-step-badge">3</span>
                                    <div>
                                        <h3 class="h6 fw-bold mb-1">Get your result instantly</h3>
                                        <p class="small text-body-secondary mb-0">Inspect formulas, copy values, or export results to JSON, CSV, or PDF for free.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top">
                            <div class="tn-promo-soft p-3 d-flex align-items-center justify-content-between gap-3">
                                <div>
                                    <div class="fw-bold small">Get More with Every Days Tool</div>
                                    <div class="text-body-secondary" style="font-size: 0.78rem;">Save favorites &amp; calculation history free.</div>
                                </div>
                                @auth
                                    <a href="{{ route('dashboard') }}" class="btn btn-tn-primary btn-sm flex-shrink-0">Workspace</a>
                                @else
                                    <a href="{{ route('register') }}" class="btn btn-tn-primary btn-sm flex-shrink-0">Create Free Account</a>
                                @endauth
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 13: Latest Guides --}}
    @if($latestPosts->isNotEmpty())
        <section class="py-5 bg-body-tertiary border-top">
            <div class="container">
                <div class="d-flex justify-content-between align-items-end mb-4">
                    <div>
                        <h2 class="h3 fw-bold mb-1 d-flex align-items-center gap-2">
                            <span class="tn-icon-tile tn-tint-blue" style="width: 34px; height: 34px; border-radius: 9px;">
                                <i data-lucide="book-open" width="17" height="17"></i>
                            </span>
                            <span>Latest Guides &amp; Tutorials</span>
                        </h2>
                        <p class="text-body-secondary mb-0">Practical walkthroughs on calculators, workflows, and productivity.</p>
                    </div>
                    <a href="{{ route('blog.index') }}" class="btn btn-tn-soft btn-sm">All Guides</a>
                </div>
                <div class="row g-3 row-cols-1 row-cols-md-3">
                    @foreach($latestPosts as $post)
                        @php
                            $catSlug = $post->category?->slug ?? '';
                            $coverImg = match (true) {
                                str_contains($catSlug, 'ai') => 'assets/images/blog-ai.svg',
                                str_contains($catSlug, 'dev') || str_contains($catSlug, 'seo') => 'assets/images/blog-dev.svg',
                                default => 'assets/images/blog-finance.svg',
                            };
                        @endphp
                        <div class="col">
                            <a href="{{ route('blog.show', $post->slug) }}" class="text-decoration-none text-reset d-block h-100">
                                <article class="tn-card tn-card-hover overflow-hidden h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="overflow-hidden border-bottom">
                                            <img src="{{ asset($coverImg) }}" alt="{{ $post->title }}" width="640" height="300" class="tn-cover-img">
                                        </div>
                                        <div class="p-4">
                                            <div class="small text-primary fw-semibold mb-2 d-inline-flex align-items-center gap-1">
                                                <i data-lucide="calendar" width="13" height="13"></i>
                                                <span>{{ $post->published_at?->format('M d, Y') ?? 'Guide' }}</span>
                                            </div>
                                            <h3 class="h6 fw-bold mb-2">{{ $post->title }}</h3>
                                            <p class="small text-body-secondary mb-0">{{ Str::limit($post->excerpt, 115) }}</p>
                                        </div>
                                    </div>
                                    <div class="px-4 pb-4">
                                        <div class="pt-2 border-top small fw-semibold text-primary d-inline-flex align-items-center gap-1">
                                            Read guide <i data-lucide="arrow-right" width="14" height="14"></i>
                                        </div>
                                    </div>
                                </article>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Section 14: FAQ Accordion --}}
    <section id="faq" class="py-5 border-top">
        <div class="container" style="max-width: 860px;">
            <div class="text-center mb-4">
                <h2 class="h3 fw-bold mb-1 d-inline-flex align-items-center gap-2">
                    <span class="tn-icon-tile tn-tint-indigo" style="width: 34px; height: 34px; border-radius: 9px;">
                        <i data-lucide="help-circle" width="17" height="17"></i>
                    </span>
                    <span>Frequently Asked Questions</span>
                </h2>
                <p class="text-body-secondary mb-0">Everything you need to know about using Every Days Tool for free.</p>
            </div>
            <div class="accordion tn-card overflow-hidden" id="homeFaqAccordion">
                @foreach([
                    ['q' => 'Are all tools on Every Days Tool really free to use?', 'a' => 'Yes. Every calculator, AI utility, developer tool, and business estimator on Every Days Tool is 100% free with no paid plans, Pro subscriptions, or locked results.'],
                    ['q' => 'Do I need to create an account to use the tools?', 'a' => 'No registration is required to run tools. Optional free accounts let you bookmark favorite tools, save calculations, and access your execution history.'],
                    ['q' => 'Can I export my results to JSON, CSV, or PDF?', 'a' => 'Yes. Supported tools provide one-click copy and free export options including JSON, CSV, and PDF directly from the result panel.'],
                    ['q' => 'Does Every Days Tool work on mobile phones and tablets?', 'a' => 'Yes. Every page and tool workspace is responsive and works smoothly across desktop, tablet, and mobile browsers.'],
                ] as $index => $faq)
                    <div class="accordion-item border-0 {{ $index > 0 ? 'border-top' : '' }}">
                        <h3 class="accordion-header">
                            <button class="accordion-button {{ $index > 0 ? 'collapsed' : '' }} fw-semibold bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#homeFaq{{ $index }}" aria-expanded="{{ $index === 0 ? 'true' : 'false' }}">
                                {{ $faq['q'] }}
                            </button>
                        </h3>
                        <div id="homeFaq{{ $index }}" class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}" data-bs-parent="#homeFaqAccordion">
                            <div class="accordion-body text-body-secondary small pt-0">
                                {{ $faq['a'] }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
