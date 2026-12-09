@extends('layouts.dashboard')

@section('title', 'Profile Settings')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Profile Settings</h1>
    <p class="text-body-secondary small mb-0">Manage your display name, email address, and optional avatar.</p>
</div>

<div class="tn-card p-4" style="max-width: 680px;">
    <form method="POST" action="{{ route('dashboard.profile.update') }}" enctype="multipart/form-data" class="row g-3">
        @csrf
        @if($user->avatar)
            <div class="col-12">
                <img src="{{ asset($user->avatar) }}" alt="User avatar" class="rounded-circle border" width="64" height="64" style="object-fit: cover;">
            </div>
        @endif
        <div class="col-md-6">
            <label class="form-label fw-semibold small" for="profile_name">Full Name</label>
            <input id="profile_name" type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold small" for="profile_email">Email Address</label>
            <input id="profile_email" type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-12">
            <label class="form-label fw-semibold small" for="profile_avatar">Avatar Image (JPG, PNG, WebP up to 2MB)</label>
            <input id="profile_avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="form-control @error('avatar') is-invalid @enderror">
            @error('avatar') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-tn-primary">Save Profile</button>
        </div>
    </form>
</div>
@endsection
