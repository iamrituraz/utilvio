@extends('layouts.app')

@section('content')
@php
    $brandName = \App\Support\Brand::name($siteSettings ?? []);
@endphp
<div class="container py-4 py-md-5">
    <x-breadcrumb :items="[['name' => 'About']]" />
    <div class="tn-card p-4 p-md-5">
        <div class="row g-4 align-items-center">
            <div class="col-lg-7">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="tn-icon-tile tn-tint-blue" style="width: 44px; height: 44px; border-radius: 12px;">
                        <i data-lucide="info" width="22" height="22"></i>
                    </span>
                    <h1 class="h2 fw-bold mb-0">About {{ $brandName }}</h1>
                </div>
                <p class="lead text-body-secondary">{{ $brandName }} is an online platform designed to make everyday digital tasks easier through accessible calculators, AI utilities, converters, developer resources and productivity tools.</p>
                <p class="mb-3">Every tool and export on this platform is free without subscriptions, PRO tiers, or payment walls. We sustain operations through non-intrusive advertising and clearly disclosed affiliate partnerships.</p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="tn-count-pill tn-tint-blue"><i data-lucide="wrench" width="13" height="13"></i> 103 Free Tools</span>
                    <span class="tn-count-pill tn-tint-emerald"><i data-lucide="shield-check" width="13" height="13"></i> Privacy First</span>
                    <span class="tn-count-pill tn-tint-purple"><i data-lucide="download" width="13" height="13"></i> Free JSON / CSV / PDF</span>
                </div>
            </div>
            <div class="col-lg-5 text-center">
                <img src="{{ asset('assets/images/hero-toolkit.svg') }}" alt="Every Days Tool All-in-One Free Toolkit Illustration" width="420" height="275" class="img-fluid rounded-4 border shadow-sm tn-visual-float">
            </div>
        </div>
    </div>
</div>
@endsection
