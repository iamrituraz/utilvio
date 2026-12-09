@extends('layouts.app')

@section('content')
    <section class="tn-hero py-4 py-md-5 border-bottom">
        <div class="container">
            <x-breadcrumb :items="[['name' => 'Categories']]" />
            <div class="tn-hero-pill mb-2">
                <i data-lucide="layers" width="14" height="14"></i>
                <span>ALL CATEGORIES</span>
            </div>
            <h1 class="h2 fw-bold mb-2">Browse Tool Categories</h1>
            <p class="text-body-secondary mb-0" style="max-width: 640px;">
                Explore free calculators, AI estimators, developer utilities, SEO analyzers, and FinOps tools organized by workflow.
            </p>
        </div>
    </section>

    <section class="py-4 py-md-5">
        <div class="container">
            <div class="row g-3 g-md-4 row-cols-1 row-cols-md-2 row-cols-lg-3">
                @foreach($categories as $category)
                    <div class="col">
                        <x-category-card :category="$category" />
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
