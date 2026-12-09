@extends('layouts.dashboard')

@section('title', 'Saved Calculations')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Saved Calculations</h1>
        <p class="text-body-secondary small mb-0">Reload saved inputs directly into any tool or remove old snapshots.</p>
    </div>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search saved title...">
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn btn-outline-primary w-100">Search</button>
    </div>
</form>

<div class="tn-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Tool</th>
                    <th>Saved At</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($calculations as $calc)
                    <tr>
                        <td class="fw-semibold">{{ $calc->title }}</td>
                        <td>{{ $calc->tool?->name }}</td>
                        <td class="text-body-secondary">{{ $calc->created_at->format('M d, Y H:i') }}</td>
                        <td class="text-end">
                            <a href="{{ route('tools.show', ['slug' => $calc->tool->slug, 'saved' => $calc->id]) }}" class="btn btn-sm btn-outline-primary">
                                Reload in Tool
                            </a>
                            <form method="POST" action="{{ route('dashboard.saved.delete', $calc) }}" class="d-inline" onsubmit="return confirm('Delete this saved calculation?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-4 text-body-secondary">No saved calculations yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $calculations->links() }}</div>
@endsection
