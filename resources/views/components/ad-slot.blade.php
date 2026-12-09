@props(['placement', 'sensitive' => false, 'toolId' => null])

@php
    $adService = app(\App\Services\Ads\AdService::class);
    $ad = $adService->resolveSlot($placement, (bool) $sensitive);
@endphp

@if($ad)
    @php
        $deviceClass = match ($ad->device_target) {
            'desktop' => 'd-none d-md-block',
            'mobile' => 'd-block d-md-none',
            default => '',
        };
    @endphp
    <aside class="tf-ad-slot my-3 {{ $deviceClass }}" aria-label="Advertisement">
        <div class="tn-card p-2 p-md-3 text-center bg-body-tertiary">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge text-bg-light border text-body-secondary" style="font-size: 0.65rem;">Advertisement</span>
                <span class="small text-body-secondary" style="font-size: 0.68rem;">Keeps all tools 100% free</span>
            </div>
            <div class="tf-ad-body" data-ad-id="{{ $ad->id }}" data-ad-track-url="{{ route('ads.click', $ad) }}" data-tool-id="{{ $toolId }}">
                {!! $ad->ad_code !!}
            </div>
        </div>
    </aside>
@endif
