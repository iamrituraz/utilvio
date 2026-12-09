@props(['category', 'tint' => null])

@php
    $tints = ['tn-tint-blue', 'tn-tint-purple', 'tn-tint-rose', 'tn-tint-emerald', 'tn-tint-amber', 'tn-tint-indigo'];
    $resolvedTint = $tint ?? $tints[abs(crc32((string) $category->slug)) % count($tints)];
    $count = $category->active_tools_count ?? $category->tools()->published()->count();
@endphp

<a href="{{ route('categories.show', $category->slug) }}" class="text-decoration-none text-reset d-block h-100">
    <div class="tn-card tn-card-hover p-4 h-100 d-flex flex-column justify-content-between">
        <div class="d-flex align-items-start gap-3">
            <div class="tn-icon-tile tn-icon-tile-lg {{ $resolvedTint }}">
                <x-illust-icon :icon="$category->icon" :slug="$category->slug" :category="$category->slug" :size="30" :alt="$category->name" />
            </div>
            <div class="flex-grow-1 min-w-0">
                <h3 class="h6 fw-bold mb-1 text-truncate">{{ $category->name }}</h3>
                <p class="text-body-secondary small mb-0" style="line-height: 1.45;">
                    {{ Str::limit($category->description, 88) }}
                </p>
            </div>
        </div>
        <div class="mt-3 pt-3 border-top d-flex align-items-center justify-content-between">
            <span class="tn-count-pill {{ $resolvedTint }}">{{ $count }} {{ Str::plural('Tool', $count) }}</span>
            <span class="text-body-secondary d-inline-flex align-items-center">
                <i data-lucide="arrow-right" width="16" height="16"></i>
            </span>
        </div>
    </div>
</a>
