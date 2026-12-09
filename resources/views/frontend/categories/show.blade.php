@extends('layouts.app')

@section('content')
    <section class="tn-hero py-4 py-md-5 border-bottom">
        <div class="container">
            <x-breadcrumb :items="[
                ['name' => 'Categories', 'url' => route('categories.index')],
                ['name' => $category->name],
            ]" />

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex flex-wrap align-items-start gap-3">
                    <span class="tn-icon-tile tn-icon-tile-lg tn-tint-blue flex-shrink-0" style="width: 56px; height: 56px; border-radius: 15px;">
                        <x-illust-icon :icon="$category->icon" :slug="$category->slug" :category="$category->slug" :size="34" :alt="$category->name" />
                    </span>
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h1 class="h2 fw-bold mb-0">{{ $category->name }}</h1>
                            <span class="tn-count-pill tn-tint-blue"><i data-lucide="wrench" width="12" height="12"></i> {{ $tools->total() }} Free Tools</span>
                        </div>
                        <p class="text-body-secondary mb-0" style="max-width: 680px;">{{ $category->description }}</p>
                    </div>
                </div>
                <img src="{{ asset('assets/images/workspace-preview.svg') }}" alt="{{ $category->name }} Tool Workspace" width="140" height="82" class="rounded-3 border shadow-sm d-none d-lg-block tn-visual-float" style="object-fit: cover;">
            </div>

            @if($category->children->isNotEmpty())
                <div class="d-flex flex-wrap gap-2 mt-4">
                    @foreach($category->children as $child)
                        <a href="{{ route('categories.show', $child->slug) }}" class="tn-filter-pill">
                            {{ $child->name }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="py-4 py-md-5">
        <div class="container">
            @if($tools->count() > 0)
                <div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-lg-4">
                    @foreach($tools as $tool)
                        <div class="col">
                            <x-tool-card :tool="$tool" />
                        </div>
                    @endforeach
                </div>
                <div class="mt-4">{{ $tools->links() }}</div>
            @else
                <div class="tn-card p-4 text-body-secondary small">
                    No tools published in <strong>{{ $category->name }}</strong> yet. Tools in this category will appear automatically once synced from the registry.
                </div>
            @endif
        </div>
    </section>
@endsection
