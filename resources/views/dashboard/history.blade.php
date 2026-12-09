@extends('layouts.dashboard')

@section('title', 'Usage History')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Recently Used Tools &amp; Execution History</h1>
    <p class="text-body-secondary small mb-0">Execution timestamps and latency (sensitive tool inputs are never recorded).</p>
</div>

<div class="tn-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Tool</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Duration</th>
                    <th>Run Time</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="fw-semibold">{{ $log->tool?->name ?? 'Tool' }}</td>
                        <td>{{ $log->tool?->category?->name ?? 'â€”' }}</td>
                        <td><span class="badge {{ $log->status === 'success' ? 'text-bg-success' : 'text-bg-warning' }}">{{ ucfirst($log->status) }}</span></td>
                        <td>{{ $log->execution_time_ms }} ms</td>
                        <td class="text-body-secondary">{{ $log->created_at?->format('M d, Y H:i:s') }}</td>
                        <td class="text-end">
                            @if($log->tool)
                                <a href="{{ route('tools.show', $log->tool->slug) }}" class="btn btn-sm btn-outline-primary">Open</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4 text-body-secondary">No tool runs recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
