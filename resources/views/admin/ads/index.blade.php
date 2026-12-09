@extends('layouts.admin')

@section('title', 'Advertisement Management')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Advertisement Management</h1>
    <p class="text-body-secondary small mb-0">Configure Google AdSense or authorized display placements, schedules, and performance CTR.</p>
</div>

@livewire('admin.ad-manager')
@endsection
