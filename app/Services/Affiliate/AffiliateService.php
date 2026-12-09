<?php

namespace App\Services\Affiliate;

use App\Models\Affiliate;
use App\Models\AffiliateClick;
use App\Models\Tool;
use App\Models\ToolAffiliate;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class AffiliateService
{
    public const PLACEMENTS = [
        'below_result' => 'Below Tool Result',
        'sidebar' => 'Tool Sidebar',
        'sponsored_card' => 'Sponsored Card',
    ];

    /**
     * @return Collection<int, ToolAffiliate>
     */
    public function getActiveForTool(Tool $tool, ?string $placement = null): Collection
    {
        $now = now();

        return ToolAffiliate::query()
            ->with('affiliate')
            ->where('tool_id', $tool->id)
            ->where('status', 'active')
            ->where('is_approved', true)
            ->when($placement, fn ($q) => $q->where('placement', $placement))
            ->where(function ($q) use ($now) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $now);
            })
            ->whereHas('affiliate', fn ($q) => $q->where('status', 'active'))
            ->orderByDesc('is_sponsored')
            ->get();
    }

    public function recordClick(Affiliate $affiliate, ?int $toolId, Request $request): void
    {
        AffiliateClick::query()->create([
            'affiliate_id' => $affiliate->id,
            'tool_id' => $toolId,
            'session_id' => $request->hasSession() ? substr($request->session()->getId(), 0, 100) : null,
            'clicked_at' => now(),
        ]);
    }
}
