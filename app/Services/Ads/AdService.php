<?php

namespace App\Services\Ads;

use App\Models\AdClick;
use App\Models\Advertisement;
use App\Models\SiteSetting;
use App\Models\UserConsent;
use Illuminate\Http\Request;

class AdService
{
    public const PLACEMENTS = [
        'header' => 'Header Banner',
        'sidebar' => 'Sidebar Slot',
        'above_tool' => 'Above Tool Panel',
        'below_tool' => 'Below Tool Panel',
        'between_content' => 'Between Content Sections',
        'footer' => 'Footer Banner',
    ];

    public function shouldDisplay(bool $isSensitiveTool = false): bool
    {
        if (SiteSetting::getValue('ads_enabled', '1') !== '1') {
            return false;
        }

        if ($isSensitiveTool && SiteSetting::getValue('ads_hide_on_sensitive_dev_tools', '1') === '1') {
            return false;
        }

        if (auth()->check()) {
            $consent = UserConsent::query()
                ->where('user_id', auth()->id())
                ->latest('consented_at')
                ->first();
            if ($consent && ! $consent->ad_consent) {
                return false;
            }
        }

        return true;
    }

    public function resolveSlot(string $placement, bool $isSensitiveTool = false, string $device = 'all'): ?Advertisement
    {
        if (! $this->shouldDisplay($isSensitiveTool)) {
            return null;
        }

        $now = now();
        $ad = Advertisement::query()
            ->where('placement', $placement)
            ->where('status', 'active')
            ->where(function ($q) use ($now) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $now);
            })
            ->whereIn('device_target', $device === 'all' ? ['all', 'desktop', 'mobile'] : ['all', $device])
            ->latest('id')
            ->first();

        if ($ad) {
            $ad->increment('impressions');
        }

        return $ad;
    }

    public function recordClick(Advertisement $advertisement, ?int $toolId, Request $request): void
    {
        AdClick::query()->create([
            'advertisement_id' => $advertisement->id,
            'tool_id' => $toolId,
            'anonymous_session_id' => $request->hasSession() ? substr($request->session()->getId(), 0, 100) : null,
            'clicked_at' => now(),
        ]);
    }
}
