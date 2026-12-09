@props(['tool', 'tint' => null])

@php
    $tints = ['tn-tint-blue', 'tn-tint-purple', 'tn-tint-rose', 'tn-tint-emerald', 'tn-tint-amber', 'tn-tint-indigo'];
    $resolvedTint = $tint ?? $tints[abs(crc32((string) ($tool->category?->slug ?? $tool->slug))) % count($tints)];
@endphp

<a href="{{ route('tools.show', $tool->slug) }}" class="text-decoration-none text-reset d-block h-100">
    <div class="tn-card tn-card-hover p-3 p-md-4 h-100 d-flex flex-column justify-content-between">
        <div>
            <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                <div class="tn-icon-tile tn-icon-tile-lg {{ $resolvedTint }}">
                    <x-illust-icon :icon="$tool->icon" :slug="$tool->slug" :category="$tool->category?->slug" :size="28" :alt="$tool->name" />
                </div>
                <div class="d-flex flex-wrap gap-1 justify-content-end">
                    @if($tool->is_new)
                        <span class="badge rounded-pill text-bg-primary bg-opacity-10 text-primary border border-primary-subtle">New</span>
                    @elseif($tool->is_trending)
                        <span class="badge rounded-pill text-bg-warning bg-opacity-10 text-warning-emphasis border border-warning-subtle">Trending</span>
                    @endif
                    <span class="tn-badge-free">Free</span>
                </div>
            </div>
            <h3 class="h6 fw-bold mb-1">{{ $tool->name }}</h3>
            <p class="text-body-secondary small mb-0" style="line-height: 1.5;">
                {{ Str::limit($tool->short_description, 88) }}
            </p>
        </div>
        <div class="mt-3 pt-2 d-flex align-items-center justify-content-between">
            <span class="btn btn-tn-soft btn-sm py-1 px-2 d-inline-flex align-items-center gap-1" style="font-size: 0.78rem;">
                Use Tool <i data-lucide="arrow-right" width="13" height="13"></i>
            </span>
            <span class="small text-body-secondary text-truncate ms-2">{{ $tool->category?->name ?? 'Utility' }}</span>
        </div>
    </div>
</a>
