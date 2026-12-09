@extends('layouts.dashboard')

@section('title', 'API Keys')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Personal API Keys</h1>
    <p class="text-body-secondary small mb-0">Free API access within fair-use limits (60 req/min). Keys are stored hashed (SHA-256).</p>
</div>

@if(session('new_api_key'))
    <div class="alert alert-warning">
        <div class="fw-bold mb-1">Copy your new API key now â€” it will not be displayed again:</div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <code id="newApiKeyCode" class="fs-6">{{ session('new_api_key') }}</code>
            <button type="button" class="btn btn-sm btn-outline-dark" onclick="window.EveryDaysToolUI.copyText(document.getElementById('newApiKeyCode').textContent, this)">Copy</button>
        </div>
    </div>
@endif

<div class="tn-card p-4 mb-4">
    <h2 class="h6 fw-bold mb-3">Create New Free API Key</h2>
    <form method="POST" action="{{ route('dashboard.api-keys.store') }}" class="row g-3 align-items-end">
        @csrf
        <div class="col-md-5">
            <label class="form-label fw-semibold small" for="api_key_name">Key Label</label>
            <input id="api_key_name" type="text" name="name" class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Local CLI Script" required>
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-5">
            <label class="form-label fw-semibold small d-block">Scopes</label>
            <div class="d-flex flex-wrap gap-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="scopes[]" value="tools:read" id="scopeRead" checked>
                    <label class="form-check-label small" for="scopeRead">tools:read</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="scopes[]" value="tools:execute" id="scopeExec" checked>
                    <label class="form-check-label small" for="scopeExec">tools:execute</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="scopes[]" value="history:read" id="scopeHist">
                    <label class="form-check-label small" for="scopeHist">history:read</label>
                </div>
            </div>
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-tn-primary">Generate Key</button>
        </div>
    </form>
</div>

<div class="tn-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Prefix</th>
                    <th>Scopes</th>
                    <th>Rate Limit</th>
                    <th>Last Used</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($keys as $key)
                    <tr>
                        <td class="fw-semibold">{{ $key->name }}</td>
                        <td><code>{{ $key->key_prefix }}...</code></td>
                        <td>{{ implode(', ', $key->scopes ?? []) }}</td>
                        <td>{{ $key->rate_limit_per_minute }} / min</td>
                        <td class="text-body-secondary">{{ $key->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('dashboard.api-keys.revoke', $key) }}" onsubmit="return confirm('Revoke this API key?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Revoke</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4 text-body-secondary">No API keys generated yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
