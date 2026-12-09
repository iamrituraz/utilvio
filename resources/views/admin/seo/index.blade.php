@extends('layouts.admin')

@section('title', 'SEO & Redirects')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">SEO, Sitemaps &amp; Redirects</h1>
    <p class="text-body-secondary small mb-0">Configure global meta tags, Search Console verification, robots.txt, and 301/302 redirects.</p>
</div>

@livewire('admin.seo-manager')
@endsection
