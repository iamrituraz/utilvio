@extends('layouts.admin')

@section('title', 'Fair-Use Monitor')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Fair-Use Resource Monitor</h1>
        <p class="text-body-secondary small mb-0">Inspect active quota windows and reset limits without paywalls.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.settings.index') }}" class="btn btn-sm btn-outline-primary">Edit Thresholds</a>
        <form method="POST" action="{{ route('admin.fair-use.prune') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-secondary">Prune Expired</button>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="tn-card p-3">
            <div class="small text-body-secondary">PDF Daily (Guest / User)</div>
            <div class="fs-5 fw-bold">{{ $settings['pdf_daily_guest'] ?? 5 }} / {{ $settings['pdf_daily_user'] ?? 15 }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="tn-card p-3">
            <div class="small text-body-secondary">Mock Rows (Guest / User)</div>
            <div class="fs-5 fw-bold">{{ $settings['mock_rows_guest'] ?? 500 }} / {{ $settings['mock_rows_user'] ?? 2000 }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="tn-card p-3">
            <div class="small text-body-secondary">URL Scans (Guest / User)</div>
            <div class="fs-5 fw-bold">{{ $settings['url_scan_guest'] ?? 3 }} / {{ $settings['url_scan_user'] ?? 10 }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="tn-card p-3">
            <div class="small text-body-secondary">API RPM (Guest / User)</div>
            <div class="fs-5 fw-bold">{{ $settings['api_rpm_guest'] ?? 30 }} / {{ $settings['api_rpm_user'] ?? 60 }}</div>
        </div>
    </div>
</div>

<div class="tn-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Limit Key</th>
                    <th>Tool ID</th>
                    <th>User ID</th>
                    <th>Attempts</th>
                    <th>Window Resets</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td><code>{{ $log->limit_key }}</code></td>
                        <td>{{ $log->tool_id ?? 'â€”' }}</td>
                        <td>{{ $log->user_id ?? 'Guest' }}</td>
                        <td><span class="badge text-bg-primary">{{ $log->attempts }}</span></td>
                        <td class="text-body-secondary">{{ $log->window_reset_at?->diffForHumans() ?? 'â€”' }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('admin.fair-use.reset', $log) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-warning">Reset Quota</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4 text-body-secondary">No active fair-use windows recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
