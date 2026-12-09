@extends('layouts.dashboard')

@section('title', 'Notifications')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Notifications</h1>
        <p class="text-body-secondary small mb-0">Platform updates, new tool releases, and security alerts.</p>
    </div>
    @if(auth()->user()->unreadNotifications()->count() > 0)
        <form method="POST" action="{{ route('dashboard.notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-primary">Mark All as Read</button>
        </form>
    @endif
</div>

<div class="tn-card p-3">
    @forelse($notifications as $notification)
        <div class="d-flex justify-content-between align-items-start gap-3 p-3 border-bottom">
            <div>
                <div class="fw-semibold small {{ $notification->read_at ? 'text-body-secondary' : '' }}">
                    {{ $notification->data['title'] ?? 'Notification' }}
                </div>
                <div class="small text-body-secondary">{{ $notification->data['message'] ?? '' }}</div>
                <div class="small text-body-secondary mt-1">{{ $notification->created_at->diffForHumans() }}</div>
            </div>
            @if(! $notification->read_at)
                <form method="POST" action="{{ route('dashboard.notifications.read', $notification->id) }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Mark Read</button>
                </form>
            @endif
        </div>
    @empty
        <div class="p-4 text-center text-body-secondary small">You have no notifications.</div>
    @endforelse
</div>
<div class="mt-3">{{ $notifications->links() }}</div>
@endsection
