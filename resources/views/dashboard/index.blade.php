@extends('layouts.dashboard')

@section('title', 'Overview')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Welcome, {{ $user->name }}</h1>
        <p class="text-body-secondary small mb-0">Free User Workspace &bull; All tools and JSON/CSV/PDF exports are unlocked for free.</p>
    </div>
    <a href="{{ route('tools.index') }}" class="btn btn-tn-primary btn-sm">Explore All Tools</a>
</div>

<div class="row g-3 mb-4">
    @foreach([
        ['label' => 'Favorites', 'value' => $favoritesCount, 'icon' => 'star', 'tint' => 'tn-tint-amber'],
        ['label' => 'Saved Results', 'value' => $savedCount, 'icon' => 'bookmark', 'tint' => 'tn-tint-blue'],
        ['label' => 'Tool Runs', 'value' => $executionsCount, 'icon' => 'zap', 'tint' => 'tn-tint-purple'],
        ['label' => 'Exports', 'value' => $exportsCount, 'icon' => 'download', 'tint' => 'tn-tint-emerald'],
        ['label' => 'API Keys', 'value' => $apiKeysCount, 'icon' => 'key', 'tint' => 'tn-tint-indigo'],
        ['label' => 'Unread Alerts', 'value' => $unreadNotifications, 'icon' => 'bell', 'tint' => 'tn-tint-rose'],
    ] as $kpi)
        <div class="col-6 col-md-4 col-xl-2">
            <div class="tn-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="small text-body-secondary">{{ $kpi['label'] }}</span>
                    <span class="tn-icon-tile {{ $kpi['tint'] }}" style="width: 30px; height: 30px; border-radius: 8px;">
                        <i data-lucide="{{ $kpi['icon'] }}" width="15" height="15"></i>
                    </span>
                </div>
                <div class="fs-4 fw-bold">{{ $kpi['value'] }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="tn-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Favorite Tools</h2>
                <a href="{{ route('dashboard.favorites') }}" class="small text-decoration-none">Manage</a>
            </div>
            @if($recentFavorites->isNotEmpty())
                <ul class="list-unstyled d-flex flex-column gap-2 mb-0 small">
                    @foreach($recentFavorites as $fav)
                        <li class="min-w-0">
                            <a href="{{ route('tools.show', $fav->slug) }}" class="text-decoration-none fw-semibold d-flex justify-content-between gap-2 py-1 min-w-0">
                                <span class="text-truncate min-w-0 flex-grow-1">{{ $fav->name }}</span>
                                <span class="text-body-secondary flex-shrink-0">&rarr;</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="small text-body-secondary mb-0">Star any tool to pin it here for one-click access.</p>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        <div class="tn-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Saved Calculations</h2>
                <a href="{{ route('dashboard.saved') }}" class="small text-decoration-none">View all</a>
            </div>
            @if($recentCalculations->isNotEmpty())
                <ul class="list-unstyled d-flex flex-column gap-2 mb-0 small">
                    @foreach($recentCalculations as $calc)
                        <li class="d-flex justify-content-between gap-2 py-1 min-w-0">
                            <a href="{{ route('tools.show', ['slug' => $calc->tool->slug, 'saved' => $calc->id]) }}" class="text-decoration-none fw-semibold text-truncate min-w-0 flex-grow-1">
                                {{ $calc->title }}
                            </a>
                            <span class="text-body-secondary flex-shrink-0">{{ $calc->created_at->diffForHumans() }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="small text-body-secondary mb-0">Run a calculator and click Save to keep snapshots here.</p>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        <div class="tn-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Recent Activity</h2>
                <a href="{{ route('dashboard.history') }}" class="small text-decoration-none">Full history</a>
            </div>
            @if($recentHistory->isNotEmpty())
                <ul class="list-unstyled d-flex flex-column gap-2 mb-0 small">
                    @foreach($recentHistory as $log)
                        <li class="d-flex justify-content-between gap-2 py-1 min-w-0">
                            <a href="{{ route('tools.show', $log->tool->slug) }}" class="text-decoration-none text-truncate min-w-0 flex-grow-1">{{ $log->tool->name }}</a>
                            <span class="text-body-secondary flex-shrink-0">{{ $log->created_at->diffForHumans() }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="small text-body-secondary mb-0">No tool runs logged yet.</p>
            @endif
        </div>
    </div>
</div>
@endsection
