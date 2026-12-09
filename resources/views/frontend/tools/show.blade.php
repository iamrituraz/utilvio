@php
    $meta = $implementation ? $implementation->getMetadata() : [];
    $isSensitive = $implementation ? $implementation->isSensitiveDeveloperTool() : false;
    $methodology = $meta['methodology'] ?? $tool->description;
    $faqs = $meta['faqs'] ?? [];
@endphp

@if($isSensitive)
    @section('skip_global_ads', true)
@endif

@extends('layouts.app')

@section('content')
<div class="container py-4 py-md-5">
    <x-breadcrumb :items="[
        ['name' => $tool->category?->name ?? 'Tools', 'url' => $tool->category ? route('categories.show', $tool->category->slug) : route('tools.index')],
        ['name' => $tool->name],
    ]" />

    {{-- Tool Header Card --}}
    <div class="tn-card p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="tn-icon-tile tn-icon-tile-lg tn-tint-blue flex-shrink-0" style="width: 58px; height: 58px; border-radius: 15px;">
                    <x-illust-icon :icon="$tool->icon" :slug="$tool->slug" :category="$tool->category?->slug" :size="34" :alt="$tool->name" />
                </div>
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h1 class="h3 fw-bold mb-0">{{ $tool->name }}</h1>
                        <span class="tn-badge-free">100% Free</span>
                    </div>
                    <p class="text-body-secondary small mb-0">{{ $tool->short_description }}</p>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <button
                    type="button"
                    class="btn btn-tn-soft btn-sm"
                    onclick="window.EveryDaysToolUI.sharePage('{{ addslashes($tool->name) }}', window.location.href, this)"
                >
                    <i data-lucide="share-2" width="14" height="14"></i>
                    Share
                </button>
                <button
                    type="button"
                    class="btn btn-tn-soft btn-sm"
                    onclick="window.EveryDaysToolUI.copyText(window.location.href, this)"
                >
                    <i data-lucide="link" width="14" height="14"></i>
                    Copy Link
                </button>
            </div>
        </div>
    </div>

    <x-ad-slot placement="above_tool" :sensitive="$isSensitive" :tool-id="$tool->id" />

    @if($isSensitive)
        <div class="alert alert-success border-0 shadow-sm rounded-3 py-2 small mb-4 d-flex align-items-center gap-2">
            <i data-lucide="shield-check" width="16" height="16"></i>
            <span>Privacy mode active: sensitive inputs are never logged and advertisements are hidden on this utility.</span>
        </div>
    @endif

    {{-- Main 2-Column Tool Workspace --}}
    <div class="tn-card p-3 p-md-4 mb-4">
        @if($implementation)
            @livewire('frontend.tool-runner', ['tool' => $tool])
        @else
            <div class="alert alert-secondary mb-0">
                This tool record is registered in the catalog and ready for its processing service.
            </div>
        @endif
    </div>

    {{-- Trust Strip (4 Cards matching Reference Image 2) --}}
    <div class="row g-3 mb-4">
        @foreach([
            ['icon' => 'zap', 'tint' => 'tn-tint-emerald', 'title' => 'Instant Result', 'desc' => 'Get results in real-time'],
            ['icon' => 'infinity', 'tint' => 'tn-tint-purple', 'title' => '100% Free', 'desc' => 'No subscription required'],
            ['icon' => 'shield-check', 'tint' => 'tn-tint-blue', 'title' => 'No Sign-Up Needed', 'desc' => 'Run immediately as a guest'],
            ['icon' => 'monitor-smartphone', 'tint' => 'tn-tint-amber', 'title' => 'All Devices', 'desc' => 'Desktop, tablet & mobile'],
        ] as $badge)
            <div class="col-6 col-lg-3">
                <div class="tn-stat-card h-100">
                    <span class="tn-icon-tile {{ $badge['tint'] }} flex-shrink-0" style="width: 40px; height: 40px; border-radius: 10px;">
                        <i data-lucide="{{ $badge['icon'] }}" width="18" height="18"></i>
                    </span>
                    <div>
                        <div class="fw-bold small">{{ $badge['title'] }}</div>
                        <div class="text-body-secondary" style="font-size: 0.75rem;">{{ $badge['desc'] }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <x-ad-slot placement="below_tool" :sensitive="$isSensitive" :tool-id="$tool->id" />

    <div class="row g-4">
        <div class="col-lg-8">
            <x-affiliate-box :tool="$tool" placement="below_result" />

            @if($methodology)
                <div class="tn-card p-4 mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="tn-icon-tile tn-tint-blue" style="width: 34px; height: 34px; border-radius: 9px;">
                            <i data-lucide="info" width="17" height="17"></i>
                        </span>
                        <h2 class="h5 fw-bold mb-0">About, Formula &amp; Methodology</h2>
                    </div>
                    <div class="text-body-secondary small lh-lg">{!! nl2br(e($methodology)) !!}</div>
                </div>
            @endif

            {{-- How to Use --}}
            <div class="tn-card p-4 mb-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="tn-icon-tile tn-tint-indigo" style="width: 34px; height: 34px; border-radius: 9px;">
                        <i data-lucide="book-open" width="17" height="17"></i>
                    </span>
                    <h2 class="h5 fw-bold mb-0">How to Use {{ $tool->name }}</h2>
                </div>
                <div class="row g-3 small">
                    <div class="col-md-4 d-flex gap-2 align-items-start">
                        <span class="tn-step-badge" style="width: 26px; height: 26px; font-size: 0.78rem;">1</span>
                        <div>
                            <div class="fw-semibold">Enter inputs</div>
                            <div class="text-body-secondary">Fill in your values or click Load Example to test sample data.</div>
                        </div>
                    </div>
                    <div class="col-md-4 d-flex gap-2 align-items-start">
                        <span class="tn-step-badge" style="width: 26px; height: 26px; font-size: 0.78rem;">2</span>
                        <div>
                            <div class="fw-semibold">Click Calculate</div>
                            <div class="text-body-secondary">Process the calculation or transformation immediately.</div>
                        </div>
                    </div>
                    <div class="col-md-4 d-flex gap-2 align-items-start">
                        <span class="tn-step-badge" style="width: 26px; height: 26px; font-size: 0.78rem;">3</span>
                        <div>
                            <div class="fw-semibold">Copy or Export</div>
                            <div class="text-body-secondary">Copy results or download JSON, CSV, or PDF for free.</div>
                        </div>
                    </div>
                </div>
            </div>

            @if(! empty($faqs))
                <div class="tn-card p-4 mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="tn-icon-tile tn-tint-purple" style="width: 34px; height: 34px; border-radius: 9px;">
                            <i data-lucide="help-circle" width="17" height="17"></i>
                        </span>
                        <h2 class="h5 fw-bold mb-0">Frequently Asked Questions</h2>
                    </div>
                    <div class="accordion" id="toolFaqAccordion">
                        @foreach($faqs as $idx => $faq)
                            <div class="accordion-item border-0 {{ $idx > 0 ? 'border-top' : '' }}">
                                <h3 class="accordion-header">
                                    <button class="accordion-button {{ $idx > 0 ? 'collapsed' : '' }} fw-semibold bg-transparent px-0" type="button" data-bs-toggle="collapse" data-bs-target="#toolFaq{{ $idx }}">
                                        {{ $faq['q'] }}
                                    </button>
                                </h3>
                                <div id="toolFaq{{ $idx }}" class="accordion-collapse collapse {{ $idx === 0 ? 'show' : '' }}" data-bs-parent="#toolFaqAccordion">
                                    <div class="accordion-body small text-body-secondary px-0 pt-0">{{ $faq['a'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <aside class="col-lg-4">
            <x-ad-slot placement="sidebar" :sensitive="$isSensitive" :tool-id="$tool->id" />
            <x-affiliate-box :tool="$tool" placement="sidebar" />
            <x-affiliate-box :tool="$tool" placement="sponsored_card" />

            <div class="tn-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
                        <i data-lucide="link-2" width="16" height="16" class="text-primary"></i>
                        <span>Related Tools</span>
                    </h2>
                    @if($tool->category)
                        <a href="{{ route('categories.show', $tool->category->slug) }}" class="small text-decoration-none">View all &rarr;</a>
                    @endif
                </div>
                @if($relatedTools->isNotEmpty())
                    <div class="d-flex flex-column gap-2">
                        @foreach($relatedTools as $related)
                            <a href="{{ route('tools.show', $related->slug) }}" class="text-decoration-none text-reset border rounded-3 p-2 px-3 d-flex align-items-center justify-content-between gap-2 min-w-0 tn-card-hover">
                                <span class="d-flex align-items-center gap-2 small fw-semibold min-w-0 flex-grow-1">
                                    <i data-lucide="{{ $related->icon ?: 'calculator' }}" width="15" height="15" class="text-primary flex-shrink-0"></i>
                                    <span class="text-truncate">{{ $related->name }}</span>
                                </span>
                                <i data-lucide="arrow-right" width="14" height="14" class="text-body-secondary flex-shrink-0"></i>
                            </a>
                        @endforeach
                    </div>
                @else
                    <p class="small text-body-secondary mb-0">More tools in this category are being added.</p>
                @endif
            </div>

            @if(isset($relatedGuides) && $relatedGuides->isNotEmpty())
                <div class="tn-card p-4 mb-4">
                    <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2">
                        <i data-lucide="book-open" width="16" height="16" class="text-primary"></i>
                        <span>Related Guides</span>
                    </h2>
                    <div class="d-flex flex-column gap-2">
                        @foreach($relatedGuides as $guide)
                            <a href="{{ route('blog.show', $guide->slug) }}" class="text-decoration-none text-reset border rounded-3 p-2 px-3 d-flex align-items-center justify-content-between gap-2 min-w-0 tn-card-hover">
                                <span class="small fw-medium text-truncate min-w-0 flex-grow-1">{{ $guide->title }}</span>
                                <i data-lucide="book-open" width="14" height="14" class="text-primary flex-shrink-0"></i>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="tn-promo-soft p-4">
                <h2 class="h6 fw-bold mb-2 d-flex align-items-center gap-2">
                    <i data-lucide="shield-check" width="16" height="16" class="text-primary"></i>
                    <span>Free-First Guarantee</span>
                </h2>
                <p class="small text-body-secondary mb-3">
                    Every tool and JSON/CSV/PDF export on Every Days Tool is 100% free with zero paywalls.
                </p>
                @guest
                    <a href="{{ route('register') }}" class="btn btn-tn-primary btn-sm w-100">Create Free Account</a>
                @else
                    <a href="{{ route('dashboard.saved') }}" class="btn btn-tn-primary btn-sm w-100">View Saved Results</a>
                @endguest
            </div>
        </aside>
    </div>

    {{-- Bottom Free Explore More Banner --}}
    <div class="tn-promo-banner p-4 p-md-5 mt-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h2 class="h4 fw-bold mb-1 text-white">Explore More {{ $tool->category?->name ?? 'Free Tools' }}</h2>
            <p class="mb-0 text-white text-opacity-75 small">
                Discover more free calculators, developer utilities, and productivity tools with zero limits.
            </p>
        </div>
        <a href="{{ $tool->category ? route('categories.show', $tool->category->slug) : route('tools.index') }}" class="btn btn-light fw-semibold text-primary px-4 rounded-3">
            Browse {{ $tool->category?->name ?? 'All Tools' }} <i data-lucide="arrow-right" width="16" height="16" class="ms-1"></i>
        </a>
    </div>
</div>
@endsection
