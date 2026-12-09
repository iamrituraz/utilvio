@extends('layouts.app')

@section('content')
<div class="container py-4 py-md-5">
    <x-breadcrumb :items="[['name' => 'Blog', 'url' => route('blog.index')], ['name' => $post->title]]" />

    <div class="row g-4">
        <div class="col-lg-8">
            @php
                $catSlug = $post->category?->slug ?? '';
                $coverImg = match (true) {
                    str_contains($catSlug, 'ai') => 'assets/images/blog-ai.svg',
                    str_contains($catSlug, 'dev') || str_contains($catSlug, 'seo') => 'assets/images/blog-dev.svg',
                    default => 'assets/images/blog-finance.svg',
                };
            @endphp
            <article class="tn-card overflow-hidden">
                <div class="border-bottom overflow-hidden">
                    <img src="{{ asset($coverImg) }}" alt="{{ $post->title }}" width="640" height="300" class="tn-cover-img">
                </div>
                <div class="p-4 p-md-5">
                    @if($post->category)
                        <a href="{{ route('categories.show', $post->category->slug) }}" class="tn-count-pill tn-tint-blue text-decoration-none mb-3 d-inline-flex align-items-center gap-1">
                            <i data-lucide="layers" width="12" height="12"></i>
                            {{ $post->category->name }}
                        </a>
                    @endif
                    <h1 class="h2 fw-bold mb-3">{{ $post->title }}</h1>
                    <div class="text-body-secondary small mb-4 pb-3 border-bottom d-flex flex-wrap align-items-center gap-3">
                        <span class="d-inline-flex align-items-center gap-1">
                            <i data-lucide="calendar" width="14" height="14"></i>
                            Published {{ optional($post->published_at ?? $post->created_at)->format('M d, Y') }}
                        </span>
                        @if($post->author)
                            <span class="d-inline-flex align-items-center gap-1">
                                <i data-lucide="user" width="14" height="14"></i>
                                By {{ $post->author->name }}
                            </span>
                        @endif
                    </div>
                    <div class="lh-lg">{!! $renderedHtml !!}</div>
                </div>
            </article>
        </div>

        <aside class="col-lg-4">
            <div class="tn-card p-4 mb-4">
                <h2 class="h6 fw-bold mb-3">Related Free Tools</h2>
                @if($relatedTools->isNotEmpty())
                    <div class="d-flex flex-column gap-2">
                        @foreach($relatedTools as $tool)
                            <a href="{{ route('tools.show', $tool->slug) }}" class="text-decoration-none text-reset border rounded-3 p-2 px-3 d-flex justify-content-between align-items-center gap-2 min-w-0 tn-card-hover">
                                <span class="small fw-semibold text-truncate min-w-0 flex-grow-1">{{ $tool->name }}</span>
                                <i data-lucide="arrow-right" width="14" height="14" class="text-primary flex-shrink-0"></i>
                            </a>
                        @endforeach
                    </div>
                @else
                    <a href="{{ route('tools.index') }}" class="btn btn-tn-primary btn-sm w-100">Explore All Tools</a>
                @endif
            </div>

            <div class="tn-promo-soft p-4">
                <h2 class="h6 fw-bold mb-2">100% Free Online Toolkit</h2>
                <p class="small text-body-secondary mb-3">Try all calculators, AI utilities, and developer tools without any subscription.</p>
                <a href="{{ route('tools.index') }}" class="btn btn-tn-primary btn-sm w-100">Explore All Tools</a>
            </div>
        </aside>
    </div>
</div>
@endsection
