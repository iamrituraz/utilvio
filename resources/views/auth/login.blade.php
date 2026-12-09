@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="row g-4 align-items-center justify-content-center">
        <div class="col-lg-5 d-none d-lg-block">
            <div class="tn-card p-4 shadow-sm">
                <img src="{{ asset('assets/images/workspace-preview.svg') }}" alt="Every Days Tool Free User Workspace Preview" width="480" height="280" class="img-fluid rounded-3 mb-3 tn-visual-float">
                <h2 class="h5 fw-bold mb-2 d-flex align-items-center gap-2">
                    <i data-lucide="sparkles" width="18" height="18" class="text-primary"></i>
                    <span>Your Free Every Days Tool Workspace</span>
                </h2>
                <ul class="list-unstyled small text-body-secondary d-grid gap-2 mb-0">
                    <li class="d-flex align-items-center gap-2"><i data-lucide="star" width="14" height="14" class="text-warning"></i> Pin your favorite calculators &amp; utilities</li>
                    <li class="d-flex align-items-center gap-2"><i data-lucide="bookmark" width="14" height="14" class="text-primary"></i> Save calculation snapshots &amp; exports</li>
                    <li class="d-flex align-items-center gap-2"><i data-lucide="shield-check" width="14" height="14" class="text-success"></i> 100% free forever — zero paywalls</li>
                </ul>
            </div>
        </div>
        <div class="col-md-7 col-lg-5">
            <div class="tn-card p-4 p-md-5 shadow-sm">
                <div class="tn-icon-tile tn-tint-blue mb-3" style="width: 44px; height: 44px; border-radius: 12px;">
                    <i data-lucide="log-in" width="20" height="20"></i>
                </div>
                <h1 class="h3 fw-bold mb-1">Welcome back</h1>
                <p class="text-body-secondary small mb-4">Sign in to access your saved calculations, favorites, or workspace.</p>

                <form method="POST" action="{{ route('login.post') }}" class="d-grid gap-3">
                    @csrf
                    <div>
                        <label class="form-label fw-semibold small" for="email">Email address</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control tn-input @error('email') is-invalid @enderror" required autofocus>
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
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember">
                            <label class="form-check-label small" for="remember">Keep me signed in</label>
                        </div>
                        <a href="{{ route('password.request') }}" class="small text-decoration-none">Forgot password?</a>
                    </div>
                    <button type="submit" class="btn btn-tn-primary">Sign In</button>
                </form>

                <hr class="my-4">
                <p class="small text-center text-body-secondary mb-0">
                    Need an optional free account? <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">Register free</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
