@extends('layouts.dashboard')

@section('title', 'Favorite Tools')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Favorite Tools</h1>
    <p class="text-body-secondary small mb-0">Quick-access list of tools you starred.</p>
</div>

@if($favorites->count() > 0)
    <div class="row g-3">
        @foreach($favorites as $tool)
            <div class="col-md-6 col-lg-4">
                <div class="tn-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="d-inline-flex align-items-center gap-2">
                                <span class="tn-icon-tile tn-tint-blue" style="width: 38px; height: 38px; border-radius: 10px;">
                                    <x-illust-icon :icon="$tool->icon" :slug="$tool->slug" :category="$tool->category?->slug" :size="22" :alt="$tool->name" />
                                </span>
                                <span class="badge text-bg-light border">{{ $tool->category?->name }}</span>
                            </span>
                            <form method="POST" action="{{ route('dashboard.favorites.remove', $tool) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                            </form>
                        </div>
                        <h2 class="h6 fw-bold mb-1">{{ $tool->name }}</h2>
                        <p class="small text-body-secondary">{{ $tool->short_description }}</p>
                    </div>
                    <a href="{{ route('tools.show', $tool->slug) }}" class="btn btn-sm btn-tn-primary mt-2">Open Tool</a>
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-3">{{ $favorites->links() }}</div>
@else
    <div class="tn-card p-5 text-center text-body-secondary small">
        <img src="{{ asset('assets/images/empty-search.svg') }}" alt="No favorite tools yet" width="180" height="112" class="mx-auto mb-3 d-block tn-visual-float">
        You haven't favorited any tools yet. Open any tool and click <strong>Favorite</strong> to bookmark it.
    </div>
@endif
@endsection
