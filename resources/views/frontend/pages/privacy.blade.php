@extends('layouts.app')

@section('content')
<div class="container py-4 py-md-5">
    <x-breadcrumb :items="[['name' => 'Privacy Policy']]" />
    <div class="tn-card p-4 p-md-5">
        <div class="row g-4 align-items-center">
            <div class="col-lg-7">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="tn-icon-tile tn-tint-purple" style="width: 44px; height: 44px; border-radius: 12px;">
                        <i data-lucide="shield" width="22" height="22"></i>
                    </span>
                    <h1 class="h2 fw-bold mb-0">Privacy Policy</h1>
                </div>
                <p class="text-body-secondary">We design our tools with privacy first. Sensitive inputs such as JWTs, <code>.env</code> configurations, passwords, and API keys are never logged in analytics or audit tables.</p>
                <p class="text-body-secondary mb-3">Registered free users may delete saved calculations or request account deletion at any time from their user dashboard.</p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="tn-count-pill tn-tint-emerald"><i data-lucide="lock" width="13" height="13"></i> Zero Sensitive Logging</span>
                    <span class="tn-count-pill tn-tint-blue"><i data-lucide="shield-check" width="13" height="13"></i> Full Data Control</span>
                </div>
            </div>
            <div class="col-lg-5 text-center">
                <img src="{{ asset('assets/images/security-privacy.svg') }}" alt="Every Days Tool Privacy Protection Shield" width="380" height="244" class="img-fluid rounded-4 border shadow-sm tn-visual-float">
            </div>
        </div>
    </div>
</div>
@endsection
