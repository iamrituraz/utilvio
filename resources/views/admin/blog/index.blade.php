@extends('layouts.admin')

@section('title', 'Blog & Guides')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Blog &amp; Content Management</h1>
    <p class="text-body-secondary small mb-0">Publish SEO guides, methodology explainers, and internal-linking content.</p>
</div>

@livewire('admin.blog-manager')
@endsection
