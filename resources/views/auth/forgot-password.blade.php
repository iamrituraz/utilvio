@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="tn-card p-4 p-md-5 shadow-sm">
                <div class="tn-icon-tile tn-tint-amber mb-3" style="width: 44px; height: 44px; border-radius: 12px;">
                    <i data-lucide="key-round" width="20" height="20"></i>
                </div>
                <h1 class="h3 fw-bold mb-1">Reset your password</h1>
                <p class="text-body-secondary small mb-4">Enter your email address and we will send you a password reset link.</p>

                <form method="POST" action="{{ route('password.email') }}" class="d-grid gap-3">
                    @csrf
                    <div>
                        <label class="form-label fw-semibold" for="email">Email address</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control tn-input @error('email') is-invalid @enderror" required autofocus>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <button type="submit" class="btn btn-tn-primary">Send Reset Link</button>
                </form>

                <hr class="my-4">
                <p class="small text-center text-body-secondary mb-0">
                    Remembered it? <a href="{{ route('login') }}" class="fw-semibold text-decoration-none">Back to login</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
