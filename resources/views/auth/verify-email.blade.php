@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="tn-card p-4 p-md-5 shadow-sm">
                <div class="tn-icon-tile tn-tint-purple mb-3" style="width: 44px; height: 44px; border-radius: 12px;">
                    <i data-lucide="mail-check" width="20" height="20"></i>
                </div>
                <h1 class="h3 fw-bold mb-2">Verify your email address</h1>
                <p class="text-body-secondary small mb-4">
                    Please click the verification link sent to <strong>{{ auth()->user()->email }}</strong>. You can request a fresh link below at any time.
                </p>

                <div class="d-flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('verification.send') }}">
                        @csrf
                        <button type="submit" class="btn btn-tn-primary">Resend Verification Email</button>
                    </form>
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Back to Dashboard</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
