@extends('layouts.admin')

@section('title', 'Audit Logs')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">System Audit Logs</h1>
    <p class="text-body-secondary small mb-0">Security and administrative activity log (sensitive secrets are never stored).</p>
</div>

<div class="tn-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Action</th>
                    <th>Actor</th>
                    <th>Entity</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td><code>{{ $log->action }}</code></td>
                        <td>{{ $log->user?->email ?? 'Guest/System' }}</td>
                        <td>{{ $log->entity_type ? class_basename($log->entity_type).' #'.$log->entity_id : 'â€”' }}</td>
                        <td>{{ $log->ip_address ?? 'â€”' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-4 text-body-secondary">No audit entries yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
