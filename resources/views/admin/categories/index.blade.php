@extends('layouts.admin')

@section('title', 'Category Management')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Category Management</h1>
    <p class="text-body-secondary small mb-0">Manage root categories, subcategories, icons, display order, and SEO metadata.</p>
</div>

@livewire('admin.category-manager')
@endsection
