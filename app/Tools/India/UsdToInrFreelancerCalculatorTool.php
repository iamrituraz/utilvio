<?php

namespace App\Tools\India;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class UsdToInrFreelancerCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'usd-to-inr-freelancer-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Indian Freelancer USD to INR Net Payout Calculator',
            'short_description' => 'Calculate actual INR bank payout from USD client invoices after platform fees, wire charges, FX spread, and GST on FX conversion.',
            'category' => 'india-calculators',
            'tool_type' => 'india',
            'icon' => 'arrow-left-right',
            'methodology' => 'Deducts platform/wire fee in USD, applies bank FX spread to mid-market USD/INR rate, and computes slab-based GST on currency conversion (Notification 13/2017 / Section 32 rule).',
            'example_input' => ['usd_invoice' => 3000, 'mid_market_rate' => 84.50, 'platform_fee_pct' => 1.0, 'fixed_wire_usd' => 15, 'fx_spread_pct' => 1.2],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'usd_invoice', 'label' => 'Client Invoice Amount ($ USD)', 'type' => 'number', 'default' => 2500, 'min' => 1, 'col' => 4, 'required' => true],
            ['name' => 'mid_market_rate', 'label' => 'Mid-Market USD/INR Rate (₹)', 'type' => 'number', 'default' => 84.5, 'min' => 1, 'step' => '0.05', 'col' => 4, 'required' => true],
            ['name' => 'platform_fee_pct', 'label' => 'Platform / Payout Fee (%)', 'type' => 'number', 'default' => 1.0, 'min' => 0, 'max' => 20, 'step' => '0.1', 'col' => 4],
            ['name' => 'fixed_wire_usd', 'label' => 'Fixed Wire / Intermediary Fee ($)', 'type' => 'number', 'default' => 0, 'min' => 0, 'step' => '1', 'col' => 6],
            ['name' => 'fx_spread_pct', 'label' => 'Bank FX Markup / Spread (%)', 'type' => 'number', 'default' => 1.5, 'min' => 0, 'max' => 10, 'step' => '0.1', 'col' => 6],
        ];
    }

    protected function rules(): array
    {
        return [
            'usd_invoice' => ['required', 'numeric', 'min:1'],
            'mid_market_rate' => ['required', 'numeric', 'min:1'],
            'platform_fee_pct' => ['nullable', 'numeric', 'min:0', 'max:25'],
            'fixed_wire_usd' => ['nullable', 'numeric', 'min:0'],
            'fx_spread_pct' => ['nullable', 'numeric', 'min:0', 'max:15'],
        ];
    }

    public function execute(array $input): array
    {
        $usd = (float) $input['usd_invoice'];
        $pctFee = $usd * ((float) ($input['platform_fee_pct'] ?? 0) / 100);
        $wire = (float) ($input['fixed_wire_usd'] ?? 0);
        $netUsd = max(0, $usd - $pctFee - $wire);

        $effRate = (float) $input['mid_market_rate'] * (1 - ((float) ($input['fx_spread_pct'] ?? 0) / 100));
        $grossInr = $netUsd * $effRate;

        // Standard Indian FX GST slab (18% on deemed value: 1% up to 1L, 0.5% 1L–10L, 0.1% above 10L; min ₹45)
        $deemed = match (true) {
            $grossInr <= 100000 => max(250, $grossInr * 0.01),
            $grossInr <= 1000000 => 1000 + (($grossInr - 100000) * 0.005),
            default => 5500 + (($grossInr - 1000000) * 0.001),
        };
        $fxGst = min(10800, $deemed * 0.18);
        $netInr = max(0, $grossInr - $fxGst);

        return [
            'net_usd' => round($netUsd, 2),
            'effective_fx_rate' => round($effRate, 2),
            'fx_gst_inr' => round($fxGst, 2),
            'net_inr_received' => round($netInr, 2),
            'total_leakage_inr' => round(($usd * (float) $input['mid_market_rate']) - $netInr, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Net INR Credited', 'value' => DecimalMath::formatCurrency($result['net_inr_received'], 'INR'), 'accent' => 'success'],
                ['label' => 'Effective USD/INR Rate', 'value' => '₹'.$result['effective_fx_rate'], 'accent' => 'primary'],
                ['label' => 'FX Conversion GST', 'value' => DecimalMath::formatCurrency($result['fx_gst_inr'], 'INR'), 'accent' => 'body'],
                ['label' => 'Total Fee + FX Leakage', 'value' => DecimalMath::formatCurrency($result['total_leakage_inr'], 'INR'), 'accent' => 'warning'],
            ],
        ];
    }
}
