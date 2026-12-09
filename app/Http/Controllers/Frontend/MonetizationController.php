<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use App\Models\Affiliate;
use App\Services\Ads\AdService;
use App\Services\Affiliate\AffiliateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MonetizationController extends Controller
{
    public function trackAdClick(Advertisement $advertisement, Request $request, AdService $ads): JsonResponse
    {
        $toolId = is_numeric($request->input('tool_id')) ? (int) $request->input('tool_id') : null;
        $ads->recordClick($advertisement, $toolId, $request);

        return response()->json(['success' => true]);
    }

    public function redirectAffiliate(Affiliate $affiliate, Request $request, AffiliateService $affiliates): RedirectResponse
    {
        if ($affiliate->status !== 'active') {
            abort(404);
        }

        $url = (string) $affiliate->affiliate_url;
        if (! preg_match('/^https?:\/\//i', $url)) {
            abort(404);
        }

        $toolId = is_numeric($request->query('tool')) ? (int) $request->query('tool') : null;
        $affiliates->recordClick($affiliate, $toolId, $request);

        return redirect()->away($url);
    }
}
