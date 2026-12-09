@extends('layouts.dashboard')

@section('title', 'Usage Statistics')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Personal Usage Statistics</h1>
    <p class="text-body-secondary small mb-0">Your 14-day activity trend, top tools, and free-first fair-use quotas.</p>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="tn-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Tool Runs (Last 14 Days)</h2>
            <canvas id="userUsageChart" height="130"></canvas>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="tn-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Your Top Tools</h2>
            @if($topTools->isNotEmpty())
                <ul class="list-group list-group-flush small">
                    @foreach($topTools as $item)
                        <li class="list-group-item d-flex justify-content-between px-0 bg-transparent">
                            <span>{{ $item->tool?->name ?? 'Tool' }}</span>
                            <span class="badge text-bg-primary rounded-pill">{{ $item->runs }} runs</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="small text-body-secondary mb-0">Run tools while signed in to view your top usage breakdown.</p>
            @endif
        </div>
    </div>
</div>

<div class="tn-card p-4">
    <h2 class="h6 fw-bold mb-3">Fair-Use Quotas for Resource-Intensive Tools</h2>
    @if($limitedTools->isNotEmpty())
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 small">
                <thead>
                    <tr><th>Tool</th><th>Used Today</th><th>Daily Free Limit</th><th>Remaining</th></tr>
                </thead>
                <tbody>
                    @foreach($limitedTools as $item)
                        <tr>
                            <td class="fw-semibold">{{ $item['tool']->name }}</td>
                            <td>{{ $item['allowance']['used'] }}</td>
                            <td>{{ $item['allowance']['limit'] }}</td>
                            <td><span class="badge text-bg-success">{{ $item['allowance']['remaining'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="small text-body-secondary mb-0">All currently published calculators and utilities have unlimited practical usage.</p>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const stats = @json($dailyStats);
    const canvas = document.getElementById('userUsageChart');
    if (canvas && window.Chart) {
        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: stats.length ? stats.map(r => r.day) : ['Today'],
                datasets: [{
                    label: 'Tool Runs',
                    data: stats.length ? stats.map(r => Number(r.runs)) : [0],
                    backgroundColor: '#4f46e5',
                    borderRadius: 6
                }]
            },
            options: { responsive: true, plugins: { legend: { display: false } } }
        });
    }
});
</script>
@endpush
