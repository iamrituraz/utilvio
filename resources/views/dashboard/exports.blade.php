@extends('layouts.dashboard')

@section('title', 'Export History')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Export History</h1>
    <p class="text-body-secondary small mb-0">Log of your free JSON, CSV, and PDF exports.</p>
</div>

<div class="tn-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Tool</th>
                    <th>Category</th>
                    <th>Format</th>
                    <th>Exported At</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($exports as $exp)
                    <tr>
                        <td class="fw-semibold">{{ $exp->tool?->name ?? 'Tool' }}</td>
                        <td>{{ $exp->tool?->category?->name ?? 'â€”' }}</td>
                        <td><span class="badge text-bg-primary">{{ strtoupper($exp->format) }}</span></td>
                        <td class="text-body-secondary">{{ $exp->created_at?->format('M d, Y H:i:s') }}</td>
                        <td class="text-end">
                            @if($exp->tool)
                                <a href="{{ route('tools.show', $exp->tool->slug) }}" class="btn btn-sm btn-outline-primary">Open Tool</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-4 text-body-secondary">No exports recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $exports->links() }}</div>
@endsection
