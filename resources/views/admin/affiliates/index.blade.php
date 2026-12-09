@extends('layouts.admin')

@section('title', 'Affiliates & Sponsored Placements')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Affiliates &amp; Sponsored Placements</h1>
    <p class="text-body-secondary small mb-0">Manage affiliate partners, sponsored approvals, schedules, clicks, and verified revenue.</p>
</div>

@livewire('admin.affiliate-manager')
@endsection
