@php
    $seoMeta = [
        'title' => '404 Page Not Found — Every Days Tool',
        'description' => 'The requested page was not found on Every Days Tool.',
        'robots' => 'noindex,nofollow',
    ];
@endphp

@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="mx-auto text-center tn-card p-5" style="max-width: 560px;">
        <div class="tn-icon-tile tn-tint-blue mx-auto mb-3" style="width: 56px; height: 56px; border-radius: 16px;">
            <i data-lucide="compass" width="28" height="28"></i>
        </div>
        <div class="small fw-bold text-primary text-uppercase mb-1">404 &bull; Page Not Found</div>
        <h1 class="h3 fw-bold mb-2">We couldn't find that page</h1>
        <p class="text-body-secondary small mb-4">
            The tool, guide, or page you requested may have moved or no longer exists. Explore our 100+ free online tools below.
        </p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ route('home') }}" class="btn btn-tn-primary">Back to Home</a>
            <a href="{{ route('tools.index') }}" class="btn btn-tn-soft">Explore All Tools</a>
        </div>
    </div>
</div>
@endsection
