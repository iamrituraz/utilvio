@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="row g-4 align-items-center justify-content-center">
        <div class="col-lg-5 d-none d-lg-block">
            <div class="tn-card p-4 shadow-sm">
                <img src="{{ asset('assets/images/hero-toolkit.svg') }}" alt="Every Days Tool 103+ Free Online Tools" width="520" height="340" class="img-fluid rounded-3 mb-3 tn-visual-float">
                <h2 class="h5 fw-bold mb-2 d-flex align-items-center gap-2">
                    <i data-lucide="gift" width="18" height="18" class="text-success"></i>
                    <span>Why Register for Free?</span>
                </h2>
                <ul class="list-unstyled small text-body-secondary d-grid gap-2 mb-0">
                    <li class="d-flex align-items-center gap-2"><i data-lucide="check-circle-2" width="14" height="14" class="text-success"></i> Higher daily fair-use limits for PDF &amp; URL tools</li>
                    <li class="d-flex align-items-center gap-2"><i data-lucide="key-round" width="14" height="14" class="text-primary"></i> Free personal API keys for REST API v1</li>
                    <li class="d-flex align-items-center gap-2"><i data-lucide="history" width="14" height="14" class="text-primary"></i> Cloud history, favorites &amp; privacy controls</li>
                </ul>
            </div>
        </div>
        <div class="col-md-7 col-lg-5">
            <div class="tn-card p-4 p-md-5 shadow-sm">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="tn-icon-tile tn-tint-emerald" style="width: 44px; height: 44px; border-radius: 12px;">
                        <i data-lucide="user-plus" width="20" height="20"></i>
                    </div>
                    <span class="tn-badge-free">100% Free Account</span>
                </div>
                <h1 class="h3 fw-bold mb-1">Create your free account</h1>
                <p class="text-body-secondary small mb-4">Save calculations, bookmark favorite tools, and export reports. No payment ever required.</p>

                <form method="POST" action="{{ route('register.post') }}" class="d-grid gap-3">
                    @csrf
                    <div>
                        <label class="form-label fw-semibold small" for="name">Full name</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control tn-input @error('name') is-invalid @enderror" required autofocus>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="form-label fw-semibold small" for="email">Email address</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control tn-input @error('email') is-invalid @enderror" required>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="form-label fw-semibold small" for="password">Password</label>
                        <div class="input-group">
                            <input id="password" type="password" name="password" class="form-control tn-input @error('password') is-invalid @enderror" required>
                            <button type="button" class="btn btn-tn-soft px-3" data-toggle-password="password" aria-label="Show password">
                                <i data-lucide="eye" width="16" height="16"></i>
                            </button>
                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small" for="password_confirmation">Confirm password</label>
                        <div class="input-group">
                            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control tn-input" required>
                            <button type="button" class="btn btn-tn-soft px-3" data-toggle-password="password_confirmation" aria-label="Show confirm password">
                                <i data-lucide="eye" width="16" height="16"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-tn-primary">Create Free Account</button>
                </form>

                <hr class="my-4">
                <p class="small text-center text-body-secondary mb-0">
                    Already registered? <a href="{{ route('login') }}" class="fw-semibold text-decoration-none">Sign in</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
