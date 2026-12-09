@props(['tool', 'placement' => null])

@php
    $affiliateService = app(\App\Services\Affiliate\AffiliateService::class);
    $assignments = $affiliateService->getActiveForTool($tool, $placement);
@endphp

@if($assignments->isNotEmpty())
    <div class="tn-card p-3 p-md-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 fw-bold mb-0">Recommended Partners</h2>
            <span class="badge text-bg-light border text-body-secondary">Partner Disclosure</span>
        </div>
        <div class="d-grid gap-2">
            @foreach($assignments as $assignment)
                @php $aff = $assignment->affiliate; @endphp
                <div class="border rounded-3 p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        @if($aff->logo)
                            <img src="{{ asset($aff->logo) }}" alt="{{ $aff->company_name }}" width="28" height="28" class="rounded">
                        @endif
                        <div>
                            <div class="fw-semibold small d-flex align-items-center gap-2">
                                <span>{{ $assignment->label ?: $aff->company_name }}</span>
                                @if($assignment->is_sponsored)
                                    <span class="badge text-bg-warning">Sponsored</span>
                                @endif
                            </div>
                            <div class="text-body-secondary" style="font-size: 0.75rem;">{{ $aff->company_name }}</div>
                        </div>
                    </div>
                    <a
                        href="{{ route('affiliates.go', ['affiliate' => $aff->id, 'tool' => $tool->id]) }}"
                        target="_blank"
                        rel="sponsored noopener noreferrer"
                        class="btn btn-tn-soft btn-sm"
                    >
                        Visit Partner
                    </a>
                </div>
            @endforeach
        </div>
        <p class="text-body-secondary mt-2 mb-0" style="font-size: 0.72rem;">
            {{ $siteSettings['affiliate_disclosure'] ?? 'Disclosure: Some links are affiliate or sponsored links. All tools remain 100% free.' }}
        </p>
    </div>
@endif
