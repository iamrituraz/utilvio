@extends('layouts.app')

@section('content')
    <section class="tn-hero py-4 py-md-5 border-bottom">
        <div class="container">
            <x-breadcrumb :items="[['name' => $pageHeading]]" />

            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <div class="tn-hero-pill mb-2">
                        <i data-lucide="grid-2x2" width="14" height="14"></i>
                        <span>TOOL DIRECTORY</span>
                    </div>
                    <h1 class="h2 fw-bold mb-2" style="letter-spacing: -0.02em;">{{ $pageHeading }}</h1>
                    <p class="text-body-secondary mb-0" style="max-width: 640px;">{{ $pageLead }}</p>
                </div>
                <div class="col-lg-4 d-none d-lg-flex justify-content-end">
                    <div class="tn-card p-3 d-flex align-items-center gap-3 shadow-sm">
                        <img src="{{ asset('assets/images/hero-toolkit.svg') }}" alt="Every Days Tool Free Toolkit Overview" width="110" height="72" class="rounded-3 tn-visual-float flex-shrink-0" style="object-fit: cover;">
                        <div>
                            <div class="fw-bold small d-flex align-items-center gap-1">
                                <i data-lucide="shield-check" width="15" height="15" class="text-success"></i>
                                <span>100% Free Access</span>
                            </div>
                            <div class="text-body-secondary" style="font-size: 0.78rem;">No subscriptions or paywalls</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-4 py-md-5" id="search-tools">
        <div class="container">
            @livewire('frontend.tool-search', [
                'categorySlug' => $initialCategory ?? '',
                'query' => request('q', ''),
                'compact' => false,
            ])
        </div>
    </section>
@endsection
