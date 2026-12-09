@extends('layouts.dashboard')

@section('title', 'Privacy & Data Controls')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Preferences, Privacy &amp; Data Deletion</h1>
    <p class="text-body-secondary small mb-0">Control your defaults, consent preferences, or permanently delete saved data or your account.</p>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="tn-card p-4">
            <h2 class="h6 fw-bold mb-3">Workspace Preferences &amp; Consent</h2>
            <form method="POST" action="{{ route('dashboard.privacy.preferences') }}" class="row g-3">
                @csrf
                <div class="col-md-6">
                    <label class="form-label fw-semibold small" for="pref_theme">Default Theme</label>
                    <select id="pref_theme" name="theme" class="form-select">
                        <option value="light" @selected($preference->theme === 'light')>Light</option>
                        <option value="dark" @selected($preference->theme === 'dark')>Dark (Deep Slate)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small" for="pref_currency">Default Currency</label>
                    <select id="pref_currency" name="currency" class="form-select">
                        @foreach(['USD', 'INR', 'EUR', 'GBP', 'CAD', 'AUD'] as $cur)
                            <option value="{{ $cur }}" @selected($preference->currency === $cur)>{{ $cur }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small" for="pref_timezone">Timezone</label>
                    <select id="pref_timezone" name="timezone" class="form-select">
                        @foreach(['UTC', 'Asia/Kolkata', 'America/New_York', 'Europe/London', 'Europe/Berlin'] as $tz)
                            <option value="{{ $tz }}" @selected($preference->timezone === $tz)>{{ $tz }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small" for="pref_language">Language</label>
                    <select id="pref_language" name="language" class="form-select">
                        <option value="en" selected>English (EN)</option>
                    </select>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="analytics_consent" value="1" id="chkAnalytics" @checked($consent?->analytics_consent ?? true)>
                        <label class="form-check-label small" for="chkAnalytics">Allow privacy-first aggregate tool usage analytics</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="ad_consent" value="1" id="chkAds" @checked($consent?->ad_consent ?? true)>
                        <label class="form-check-label small" for="chkAds">Allow standard advertising display outside sensitive developer utilities</label>
                    </div>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-tn-primary">Save Preferences</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-5 d-grid gap-4">
        <div class="tn-card p-4 border-warning">
            <h2 class="h6 fw-bold mb-2">Delete Saved History &amp; Calculations</h2>
            <p class="small text-body-secondary mb-3">Removes all saved calculations, favorites, usage logs, and export history while keeping your account active.</p>
            <form method="POST" action="{{ route('dashboard.privacy.purge-data') }}" onsubmit="return confirm('Permanently delete all saved calculations, favorites, and logs?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-warning btn-sm">Delete All Saved Data</button>
            </form>
        </div>

        <div class="tn-card p-4 border-danger">
            <h2 class="h6 fw-bold text-danger mb-2">Delete Account Permanently</h2>
            <p class="small text-body-secondary mb-3">Permanently deletes your account and all associated records. This cannot be undone.</p>
            <form method="POST" action="{{ route('dashboard.privacy.delete-account') }}" onsubmit="return confirm('Permanently delete your account? This action is irreversible.');" class="d-grid gap-2">
                @csrf
                @method('DELETE')
                <input type="password" name="password" class="form-control form-control-sm @error('password') is-invalid @enderror" placeholder="Confirm current password" required>
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <button type="submit" class="btn btn-danger btn-sm">Permanently Delete Account</button>
            </form>
        </div>
    </div>
</div>
@endsection
