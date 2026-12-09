@extends('layouts.app')

@section('content')
@php
    $brandName = \App\Support\Brand::name($siteSettings ?? []);
@endphp
<div class="container py-4 py-md-5">
    <x-breadcrumb :items="[['name' => 'Terms of Use']]" />
    <div class="tn-card p-4 p-md-5">
        <div class="row g-4 align-items-center">
            <div class="col-lg-7">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="tn-icon-tile tn-tint-indigo" style="width: 44px; height: 44px; border-radius: 12px;">
                        <i data-lucide="file-text" width="22" height="22"></i>
                    </span>
                    <h1 class="h2 fw-bold mb-0">Terms of Use</h1>
                </div>
                <p class="text-body-secondary">All tools on {{ $brandName }} are provided free of charge for informational, engineering, and financial estimation purposes.</p>
                <p class="text-body-secondary mb-0">Automated abuse or attempts to circumvent fair-use rate limits are prohibited.</p>
            </div>
            <div class="col-lg-5 text-center">
                <img src="{{ asset('assets/images/security-privacy.svg') }}" alt="Every Days Tool Fair-Use & Terms Illustration" width="360" height="231" class="img-fluid rounded-4 border shadow-sm tn-visual-float">
            </div>
        </div>
    </div>
</div>
@endsection
