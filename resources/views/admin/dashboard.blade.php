@extends('layouts.admin')

@section('title', 'Overview')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Admin Overview</h1>
        <p class="text-body-secondary small mb-0">Live platform metrics, tool usage, monetization, and recent activity.</p>
    </div>
    <a href="{{ route('admin.tools.index') }}" class="btn btn-tn-primary btn-sm">Manage Tools &amp; Registry</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="tn-card p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="small text-body-secondary">Total Users</span>
                <span class="tn-icon-tile tn-tint-blue" style="width: 32px; height: 32px; border-radius: 9px;">
                    <i data-lucide="users" width="16" height="16"></i>
                </span>
            </div>
            <div class="fs-4 fw-bold">{{ number_format($stats['total_users']) }}</div>
            <div class="small text-success">+{{ $stats['new_registrations_30d'] }} in 30d</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="tn-card p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="small text-body-secondary">Published Tools</span>
                <span class="tn-icon-tile tn-tint-purple" style="width: 32px; height: 32px; border-radius: 9px;">
                    <i data-lucide="wrench" width="16" height="16"></i>
                </span>
            </div>
            <div class="fs-4 fw-bold">{{ $stats['published_tools'] }} <span class="fs-6 text-body-secondary">/ {{ $stats['total_tools'] }}</span></div>
            <div class="small text-body-secondary">{{ $stats['total_categories'] }} categories</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="tn-card p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="small text-body-secondary">Tool Executions</span>
                <span class="tn-icon-tile tn-tint-emerald" style="width: 32px; height: 32px; border-radius: 9px;">
                    <i data-lucide="zap" width="16" height="16"></i>
                </span>
            </div>
            <div class="fs-4 fw-bold">{{ number_format($stats['total_executions']) }}</div>
            <div class="small text-body-secondary">{{ number_format($stats['guest_executions']) }} guest runs</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="tn-card p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="small text-body-secondary">Active Visitors (30d)</span>
                <span class="tn-icon-tile tn-tint-amber" style="width: 32px; height: 32px; border-radius: 9px;">
                    <i data-lucide="activity" width="16" height="16"></i>
                </span>
            </div>
            <div class="fs-4 fw-bold">{{ number_format($stats['monthly_active_visitors']) }}</div>
            <div class="small text-body-secondary">{{ number_format($stats['daily_active_visitors']) }} today</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="tn-card p-3">
            <div class="small text-body-secondary">Ad Impressions</div>
            <div class="fs-5 fw-bold">{{ number_format($stats['ad_impressions']) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="tn-card p-3">
            <div class="small text-body-secondary">Ad Clicks</div>
            <div class="fs-5 fw-bold">{{ number_format($stats['ad_clicks']) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="tn-card p-3">
            <div class="small text-body-secondary">Affiliate Clicks</div>
            <div class="fs-5 fw-bold">{{ number_format($stats['affiliate_clicks']) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="tn-card p-3">
            <div class="small text-body-secondary">Verified Affiliate Revenue</div>
            <div class="fs-5 fw-bold text-success">${{ number_format($stats['verified_affiliate_revenue'] ?? 0, 2) }}</div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="tn-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Tool Usage &amp; Views (Last 14 Days)</h2>
            <canvas id="usageTrendChart" height="140"></canvas>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="tn-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Tools by Category</h2>
            <div style="height: 240px;">
                <canvas id="categoryDistributionChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="tn-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Most-Used Tools</h2>
            @if($mostUsedTools->isNotEmpty())
                <ul class="list-group list-group-flush small">
                    @foreach($mostUsedTools as $tool)
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 bg-transparent">
                            <span>{{ $tool->name }} <span class="text-body-secondary">({{ $tool->category?->name }})</span></span>
                            <span class="badge text-bg-primary rounded-pill">{{ $tool->usage_logs_count }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="small text-body-secondary mb-0">No tool executions recorded yet.</p>
            @endif
        </div>
    </div>
    <div class="col-lg-6">
        <div class="tn-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Recent Activity</h2>
            @if($recentActivities->isNotEmpty())
                <ul class="list-group list-group-flush small">
                    @foreach($recentActivities as $log)
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 bg-transparent">
                            <span><code>{{ $log->action }}</code> &mdash; {{ $log->user?->email ?? 'System' }}</span>
                            <span class="text-body-secondary">{{ $log->created_at?->diffForHumans() }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="small text-body-secondary mb-0">No audit events recorded yet.</p>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const trendData = @json($usageTrend);
    const catData = @json($categoryDistribution);

    const trendCanvas = document.getElementById('usageTrendChart');
    if (trendCanvas && window.Chart) {
        new Chart(trendCanvas, {
            type: 'line',
            data: {
                labels: trendData.length ? trendData.map(r => r.usage_date) : ['Today'],
                datasets: [
                    {
                        label: 'Executions',
                        data: trendData.length ? trendData.map(r => Number(r.executions)) : [0],
                        borderColor: '#155EEF',
                        backgroundColor: 'rgba(21, 94, 239, 0.12)',
                        tension: 0.3,
                        fill: true
                    },
                    {
                        label: 'Page Views',
                        data: trendData.length ? trendData.map(r => Number(r.views)) : [0],
                        borderColor: '#7C3AED',
                        tension: 0.3
                    }
                ]
            },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });
    }

    const catCanvas = document.getElementById('categoryDistributionChart');
    if (catCanvas && window.Chart) {
        new Chart(catCanvas, {
            type: 'bar',
            data: {
                labels: catData.map(c => c.name),
                datasets: [{
                    label: 'Tools',
                    data: catData.map(c => Number(c.count)),
                    backgroundColor: '#155EEF',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { maxRotation: 35, minRotation: 20, font: { size: 11 } } },
                    y: { beginAtZero: true }
                }
            }
        });
    }
});
</script>
@endpush
