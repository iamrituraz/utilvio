@extends('layouts.app')

@section('content')
    <section class="tn-hero py-4 py-md-5 border-bottom">
        <div class="container">
            <x-breadcrumb :items="[['name' => 'Blog']]" />
            <div class="tn-hero-pill mb-2">
                <i data-lucide="book-open" width="14" height="14"></i>
                <span>GUIDES &amp; TUTORIALS</span>
            </div>
            <h1 class="h2 fw-bold mb-2">Guides &amp; Methodology</h1>
            <p class="text-body-secondary mb-0" style="max-width: 640px;">
                Technical guides, tax &amp; FinOps explainers, and developer productivity notes.
            </p>
        </div>
    </section>

    <section class="py-4 py-md-5">
        <div class="container">
            @if($posts->count() > 0)
                <div class="row g-3 g-md-4">
                    @foreach($posts as $post)
                        @php
                            $catSlug = $post->category?->slug ?? '';
                            $coverImg = match (true) {
                                str_contains($catSlug, 'ai') => 'assets/images/blog-ai.svg',
                                str_contains($catSlug, 'dev') || str_contains($catSlug, 'seo') => 'assets/images/blog-dev.svg',
                                default => 'assets/images/blog-finance.svg',
                            };
                        @endphp
                        <div class="col-md-4">
                            <a href="{{ route('blog.show', $post->slug) }}" class="text-decoration-none text-reset d-block h-100">
                                <article class="tn-card tn-card-hover overflow-hidden h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="overflow-hidden border-bottom">
                                            <img src="{{ asset($coverImg) }}" alt="{{ $post->title }}" width="640" height="300" class="tn-cover-img">
                                        </div>
                                        <div class="p-4">
                                            <span class="tn-count-pill tn-tint-blue mb-3 d-inline-flex align-items-center gap-1">
                                                <i data-lucide="layers" width="12" height="12"></i>
                                                {{ $post->category?->name ?? 'Guide' }}
                                            </span>
                                            <h2 class="h5 fw-bold mb-2">{{ $post->title }}</h2>
                                            <p class="text-body-secondary small mb-0">{{ $post->excerpt }}</p>
                                        </div>
                                    </div>
                                    <div class="px-4 pb-4">
                                        <div class="pt-2 border-top small fw-semibold text-primary d-inline-flex align-items-center gap-1">
                                            Read guide <i data-lucide="arrow-right" width="14" height="14"></i>
                                        </div>
                                    </div>
                                </article>
                            </a>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4">{{ $posts->links() }}</div>
            @else
                <div class="tn-card p-4 text-body-secondary small">No articles published yet.</div>
            @endif
        </div>
    </section>
@endsection
