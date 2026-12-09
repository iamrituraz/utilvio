@extends('layouts.admin')

@section('title', 'System Health & Cache')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">System Health, Queue &amp; Cache</h1>
        <p class="text-body-secondary small mb-0">100% PHP runtime diagnostics, queue status, storage checks, and cache controls.</p>
    </div>
    <form method="POST" action="{{ route('admin.system.clear-cache') }}">
        @csrf
        <button type="submit" class="btn btn-tn-primary btn-sm">Clear Caches &amp; Temp Uploads</button>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="tn-card p-3">
            <div class="small text-body-secondary">PHP / Laravel Runtime</div>
            <div class="fw-bold">PHP {{ $info['php_version'] }} / Laravel {{ $info['laravel_version'] }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="tn-card p-3">
            <div class="small text-body-secondary">Database Engine</div>
            <div class="fw-bold">{{ strtoupper($info['db_driver']) }} ({{ $info['db_version'] }})</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="tn-card p-3">
            <div class="small text-body-secondary">Environment &amp; Debug</div>
            <div class="fw-bold">{{ strtoupper($info['env']) }} &bull; Debug {{ $info['debug'] ? 'ON' : 'OFF' }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="tn-card p-3">
            <div class="small text-body-secondary">Cache / Queue Drivers</div>
            <div class="fw-bold">{{ $info['cache_driver'] }} / {{ $info['queue_driver'] }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="tn-card p-3">
            <div class="small text-body-secondary">Pending / Failed Queue Jobs</div>
            <div class="fw-bold">{{ $info['pending_jobs'] }} pending / {{ $info['failed_jobs'] }} failed</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="tn-card p-3">
            <div class="small text-body-secondary">Storage Logs Writable</div>
            <div class="fw-bold text-{{ $info['storage_writable'] ? 'success' : 'danger' }}">{{ $info['storage_writable'] ? 'Writable' : 'Not Writable' }}</div>
        </div>
    </div>
</div>
@endsection
