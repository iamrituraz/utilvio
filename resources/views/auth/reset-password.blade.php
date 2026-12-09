@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="tn-card p-4 p-md-5 shadow-sm">
                <div class="tn-icon-tile tn-tint-blue mb-3" style="width: 44px; height: 44px; border-radius: 12px;">
                    <i data-lucide="lock" width="20" height="20"></i>
                </div>
                <h1 class="h3 fw-bold mb-1">Choose a new password</h1>
                <p class="text-body-secondary small mb-4">Enter a strong new password (at least 8 characters with letters and numbers).</p>

                <form method="POST" action="{{ route('password.update') }}" class="d-grid gap-3">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div>
                        <label class="form-label fw-semibold" for="email">Email address</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $email) }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="form-label fw-semibold" for="password">New password</label>
                        <div class="input-group">
                            <input id="password" type="password" name="password" class="form-control tn-input @error('password') is-invalid @enderror" required>
                            <button type="button" class="btn btn-tn-soft px-3" data-toggle-password="password" aria-label="Show password">
                                <i data-lucide="eye" width="16" height="16"></i>
                            </button>
                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="form-label fw-semibold" for="password_confirmation">Confirm password</label>
                        <div class="input-group">
                            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control tn-input" required>
                            <button type="button" class="btn btn-tn-soft px-3" data-toggle-password="password_confirmation" aria-label="Show confirm password">
                                <i data-lucide="eye" width="16" height="16"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-tn-primary">Reset Password</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
