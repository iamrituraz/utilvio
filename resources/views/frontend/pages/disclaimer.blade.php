@extends('layouts.app')

@section('content')
@php
    $brandName = \App\Support\Brand::name($siteSettings ?? []);
@endphp
<div class="container py-4 py-md-5">
    <x-breadcrumb :items="[['name' => 'Disclaimer']]" />
    <div class="tn-card p-4 p-md-5">
        <div class="row g-4 align-items-center">
            <div class="col-lg-7">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="tn-icon-tile tn-tint-amber" style="width: 44px; height: 44px; border-radius: 12px;">
                        <i data-lucide="alert-triangle" width="22" height="22"></i>
                    </span>
                    <h1 class="h2 fw-bold mb-0">Disclaimer</h1>
                </div>
                <p class="text-body-secondary mb-3">
                    All calculators, converters, AI cost estimators, developer utilities, and guides on <strong>{{ $brandName }}</strong> are provided strictly for general informational, educational, and planning purposes.
                </p>
                <p class="text-body-secondary mb-3">
                    While formulas, tax calculations, and benchmark pricing models are verified carefully, outputs do not constitute formal financial, tax, legal, medical, engineering, or investment advice. Always confirm official rates, statutory deductions, or production outputs with a qualified professional or primary provider documentation.
                </p>
                <p class="text-body-secondary mb-0">
                    External product links marked as partner or affiliate recommendations may earn a referral commission at no additional cost to you. All tools on {{ $brandName }} remain free to use.
                </p>
            </div>
            <div class="col-lg-5 text-center">
                <img src="{{ asset('assets/images/security-privacy.svg') }}" alt="Informational disclaimer on Every Days Tool" width="380" height="244" class="img-fluid rounded-4 border shadow-sm tn-visual-float">
            </div>
        </div>
    </div>
</div>
@endsection
