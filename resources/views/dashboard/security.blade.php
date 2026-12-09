@extends('layouts.dashboard')

@section('title', 'Account Security')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Account Security</h1>
    <p class="text-body-secondary small mb-0">Update your password and review recent security events.</p>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="tn-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Change Password</h2>
            <form method="POST" action="{{ route('dashboard.security.password') }}" class="d-grid gap-3">
                @csrf
                <div>
                    <label class="form-label fw-semibold small" for="current_password">Current Password</label>
                    <input id="current_password" type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                    @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="form-label fw-semibold small" for="new_password">New Password (min 8 chars, letters + numbers)</label>
                    <input id="new_password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="form-label fw-semibold small" for="new_password_confirmation">Confirm New Password</label>
                    <input id="new_password_confirmation" type="password" name="password_confirmation" class="form-control" required>
                </div>
                <div>
                    <button type="submit" class="btn btn-tn-primary">Update Password</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="tn-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Recent Account Activity</h2>
            @if($recentSecurityLogs->isNotEmpty())
                <ul class="list-group list-group-flush small">
                    @foreach($recentSecurityLogs as $log)
                        <li class="list-group-item d-flex justify-content-between px-0 bg-transparent">
                            <span><code>{{ $log->action }}</code></span>
                            <span class="text-body-secondary">{{ $log->created_at?->diffForHumans() }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="small text-body-secondary mb-0">No recent account security events.</p>
            @endif
        </div>
    </div>
</div>
@endsection
