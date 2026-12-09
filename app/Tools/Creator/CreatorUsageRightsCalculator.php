<?php

namespace App\Tools\Creator;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class CreatorUsageRightsCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'creator-usage-rights-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Creator Usage Rights & Licensing Calculator',
            'short_description' => 'Calculate paid media licensing fees, organic repost rights, and category exclusivity add-ons on top of base creative fees.',
            'category' => 'creator-tools',
            'tool_type' => 'creator',
            'icon' => 'shield-check',
            'methodology' => 'Applies standard industry licensing multipliers: Paid Ad Usage (+25–30% per 30 days), Category Exclusivity (+35–50% per 30 days), and Perpetual buyout multipliers.',
            'example_input' => ['base_creative_fee' => 1200, 'usage_type' => 'paid_social', 'duration_days' => 90, 'exclusivity' => true],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'base_creative_fee', 'label' => 'Base Creative / Sponsorship Fee ($)', 'type' => 'number', 'default' => 1000, 'min' => 0, 'step' => 10, 'col' => 4, 'required' => true],
            ['name' => 'usage_type', 'label' => 'Usage Scope', 'type' => 'select', 'options' => ['organic_only' => 'Organic Brand Repost Only (15%/mo)', 'paid_social' => 'Paid Social Ads / Spark (25%/mo)', 'all_media' => 'All Digital + Print / OOH (40%/mo)', 'perpetual' => 'Perpetual Global Buyout (+200%)'], 'default' => 'paid_social', 'col' => 4],
            ['name' => 'duration_days', 'label' => 'License Duration (Days)', 'type' => 'select', 'options' => ['30' => '30 Days', '90' => '90 Days', '180' => '180 Days', '365' => '365 Days'], 'default' => '90', 'col' => 4],
            ['name' => 'exclusivity', 'label' => 'Category Exclusivity (+35% per 30d)', 'type' => 'checkbox', 'default' => false, 'col' => 12, 'help' => 'Creator cannot work with direct competitors during license window'],
        ];
    }

    protected function rules(): array
    {
        return [
            'base_creative_fee' => ['required', 'numeric', 'min:0'],
            'usage_type' => ['required', 'in:organic_only,paid_social,all_media,perpetual'],
            'duration_days' => ['required', 'integer', 'in:30,90,180,365'],
            'exclusivity' => ['nullable', 'boolean'],
        ];
    }

    public function execute(array $input): array
    {
        $base = (float) $input['base_creative_fee'];
        $months = (int) $input['duration_days'] / 30;

        $usageFee = match ($input['usage_type']) {
            'organic_only' => $base * 0.15 * $months,
            'paid_social' => $base * 0.25 * $months,
            'all_media' => $base * 0.40 * $months,
            'perpetual' => $base * 2.0,
        };

        $exclusivityFee = ! empty($input['exclusivity']) ? ($base * 0.35 * $months) : 0.0;
        $total = $base + $usageFee + $exclusivityFee;

        return [
            'base_fee' => round($base, 2),
            'licensing_fee' => round($usageFee, 2),
            'exclusivity_fee' => round($exclusivityFee, 2),
            'total_contract_value' => round($total, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Base Creative Fee', 'value' => DecimalMath::formatCurrency($result['base_fee'], 'USD'), 'accent' => 'body'],
                ['label' => 'Usage Licensing Fee', 'value' => DecimalMath::formatCurrency($result['licensing_fee'], 'USD'), 'accent' => 'primary'],
                ['label' => 'Exclusivity Fee', 'value' => DecimalMath::formatCurrency($result['exclusivity_fee'], 'USD'), 'accent' => 'warning'],
                ['label' => 'Total Contract Value', 'value' => DecimalMath::formatCurrency($result['total_contract_value'], 'USD'), 'accent' => 'success'],
            ],
        ];
    }
}
