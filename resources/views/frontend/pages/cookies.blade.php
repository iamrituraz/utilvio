@extends('layouts.app')

@section('content')
@php
    $brandName = \App\Support\Brand::name($siteSettings ?? []);
@endphp
<div class="container py-4 py-md-5">
    <x-breadcrumb :items="[['name' => 'Cookie Policy']]" />
    <div class="tn-card p-4 p-md-5">
        <div class="row g-4 align-items-center">
            <div class="col-lg-7">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="tn-icon-tile tn-tint-blue" style="width: 44px; height: 44px; border-radius: 12px;">
                        <i data-lucide="shield" width="22" height="22"></i>
                    </span>
                    <h1 class="h2 fw-bold mb-0">Cookie Policy</h1>
                </div>
                <p class="text-body-secondary mb-3">
                    <strong>{{ $brandName }}</strong> uses strictly necessary cookies and local browser storage to deliver core security and usability features, including CSRF protection, session state for optional free user accounts, fair-use rate-limit enforcement, and your chosen light or dark theme preference.
                </p>
                <p class="text-body-secondary mb-3">
                    When optional analytics identifiers (such as Google Analytics 4) are configured, non-essential analytics scripts only load if you explicitly opt in. Essential security and session cookies remain active so core tools function reliably.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-tn-primary btn-sm" onclick="localStorage.setItem('edt_cookie_consent', 'accepted'); document.getElementById('cookiePrefStatus').textContent = 'Preferences saved: Analytics consent accepted.';">
                        Accept Optional Analytics
                    </button>
                    <button type="button" class="btn btn-tn-soft btn-sm" onclick="localStorage.setItem('edt_cookie_consent', 'rejected'); document.getElementById('cookiePrefStatus').textContent = 'Preferences saved: Essential cookies only.';">
                        Essential Cookies Only
                    </button>
                </div>
                <div id="cookiePrefStatus" class="small text-body-secondary mt-2" aria-live="polite"></div>
            </div>
            <div class="col-lg-5 text-center">
                <img src="{{ asset('assets/images/security-privacy.svg') }}" alt="Cookie and privacy preferences on Every Days Tool" width="380" height="244" class="img-fluid rounded-4 border shadow-sm tn-visual-float">
            </div>
        </div>
    </div>
</div>
@endsection
