@extends('layouts.admin')

@section('title', 'Tools & Registry')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Tools &amp; Centralized Registry</h1>
    <p class="text-body-secondary small mb-0">Manage published tools, declarative schemas, scheduling, and sync code-registered services.</p>
</div>

@livewire('admin.tool-manager')
@endsection
