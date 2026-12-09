@extends('layouts.admin')

@section('title', 'Settings & Fair-Use')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Site Settings &amp; Fair-Use Engine</h1>
    <p class="text-body-secondary small mb-0">Configure branding, disclosures, and free-first resource fair-use thresholds.</p>
</div>

<div class="tn-card p-4">
    <form method="POST" action="{{ route('admin.settings.update') }}" class="row g-3">
        @csrf
        <div class="col-md-4">
            <label class="form-label fw-semibold">Site Name</label>
            <input type="text" name="site_name" value="{{ old('site_name', \App\Support\Brand::name($settings ?? [])) }}" class="form-control" required>
        </div>
        <div class="col-md-8">
            <label class="form-label fw-semibold">Tagline</label>
            <input type="text" name="site_tagline" value="{{ old('site_tagline', $settings['site_tagline'] ?? '') }}" class="form-control" required>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">Contact Email</label>
            <input type="email" name="contact_email" value="{{ old('contact_email', $settings['contact_email'] ?? '') }}" class="form-control" required>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">Fair-Use Protection Enabled</label>
            <select name="fair_use_enabled" class="form-select">
                <option value="1" @selected(($settings['fair_use_enabled'] ?? '1') === '1')>Enabled</option>
                <option value="0" @selected(($settings['fair_use_enabled'] ?? '1') === '0')>Disabled</option>
            </select>
        </div>

        <div class="col-12"><hr class="my-2"><h2 class="h6 fw-bold mb-0">Free-First Daily Fair-Use Thresholds</h2></div>

        <div class="col-md-4">
            <label class="form-label fw-semibold">PDF Tools Daily (Guest)</label>
            <input type="number" name="pdf_daily_guest" value="{{ old('pdf_daily_guest', $settings['pdf_daily_guest'] ?? 5) }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold">PDF Tools Daily (Free User)</label>
            <input type="number" name="pdf_daily_user" value="{{ old('pdf_daily_user', $settings['pdf_daily_user'] ?? 15) }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold">Mock Data Rows / Run (Guest)</label>
            <input type="number" name="mock_rows_guest" value="{{ old('mock_rows_guest', $settings['mock_rows_guest'] ?? 500) }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold">Mock Data Rows / Run (Free User)</label>
            <input type="number" name="mock_rows_user" value="{{ old('mock_rows_user', $settings['mock_rows_user'] ?? 2000) }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold">External URL Scans Daily (Guest)</label>
            <input type="number" name="url_scan_guest" value="{{ old('url_scan_guest', $settings['url_scan_guest'] ?? 3) }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold">External URL Scans Daily (Free User)</label>
            <input type="number" name="url_scan_user" value="{{ old('url_scan_user', $settings['url_scan_user'] ?? 10) }}" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">AI Gen Daily (Guest)</label>
            <input type="number" name="ai_gen_daily_guest" value="{{ old('ai_gen_daily_guest', $settings['ai_gen_daily_guest'] ?? 5) }}" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">AI Gen Daily (Free User)</label>
            <input type="number" name="ai_gen_daily_user" value="{{ old('ai_gen_daily_user', $settings['ai_gen_daily_user'] ?? 20) }}" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">API Req / Min (Guest)</label>
            <input type="number" name="api_rpm_guest" value="{{ old('api_rpm_guest', $settings['api_rpm_guest'] ?? 30) }}" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">API Req / Min (Free User)</label>
            <input type="number" name="api_rpm_user" value="{{ old('api_rpm_user', $settings['api_rpm_user'] ?? 60) }}" class="form-control">
        </div>

        <div class="col-12">
            <label class="form-label fw-semibold">Affiliate Disclosure Text</label>
            <input type="text" name="affiliate_disclosure" value="{{ old('affiliate_disclosure', $settings['affiliate_disclosure'] ?? '') }}" class="form-control" required>
        </div>

        <div class="col-12">
            <button type="submit" class="btn btn-tn-primary">Save Settings</button>
        </div>
    </form>
</div>
@endsection
