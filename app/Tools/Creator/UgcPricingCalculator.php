<?php

namespace App\Tools\Creator;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class UgcPricingCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'ugc-pricing-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'UGC Pricing Calculator',
            'short_description' => 'Price User-Generated Content packages including base videos, extra hooks, raw footage, paid ad usage rights, and whitelisting.',
            'category' => 'creator-tools',
            'tool_type' => 'creator',
            'icon' => 'video',
            'methodology' => 'Total UGC Quote = (Video Count × Base Rate) + (Extra Hooks × Hook Rate) + Raw Footage Add-on + Paid Usage Licensing + Whitelisting.',
            'example_input' => ['video_count' => 3, 'base_rate_per_video' => 250, 'extra_hooks' => 4, 'raw_footage' => true, 'paid_usage_months' => 3, 'whitelisting_months' => 1],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'video_count', 'label' => 'Base UGC Videos', 'type' => 'number', 'default' => 2, 'min' => 1, 'col' => 4, 'required' => true],
            ['name' => 'base_rate_per_video', 'label' => 'Base Rate / Video ($)', 'type' => 'number', 'default' => 200, 'min' => 0, 'step' => 10, 'col' => 4, 'required' => true],
            ['name' => 'extra_hooks', 'label' => 'Extra Hook Variations ($50 ea)', 'type' => 'number', 'default' => 2, 'min' => 0, 'col' => 4],
            ['name' => 'paid_usage_months', 'label' => 'Paid Ad Usage Rights (Months, +25%/mo)', 'type' => 'number', 'default' => 3, 'min' => 0, 'max' => 24, 'col' => 4],
            ['name' => 'whitelisting_months', 'label' => 'Spark/Whitelisting (Months, +30%/mo)', 'type' => 'number', 'default' => 0, 'min' => 0, 'max' => 24, 'col' => 4],
            ['name' => 'raw_footage', 'label' => 'Include Raw Unedited Footage (+30%)', 'type' => 'checkbox', 'default' => false, 'col' => 4, 'help' => 'Add 30% for raw files'],
        ];
    }

    protected function rules(): array
    {
        return [
            'video_count' => ['required', 'integer', 'min:1'],
            'base_rate_per_video' => ['required', 'numeric', 'min:0'],
            'extra_hooks' => ['nullable', 'integer', 'min:0'],
            'paid_usage_months' => ['nullable', 'integer', 'min:0', 'max:36'],
            'whitelisting_months' => ['nullable', 'integer', 'min:0', 'max:36'],
            'raw_footage' => ['nullable', 'boolean'],
        ];
    }

    public function execute(array $input): array
    {
        $baseTotal = (int) $input['video_count'] * (float) $input['base_rate_per_video'];
        $hooksCost = (int) ($input['extra_hooks'] ?? 0) * 50;
        $rawCost = ! empty($input['raw_footage']) ? $baseTotal * 0.30 : 0.0;
        $usageCost = $baseTotal * 0.25 * (int) ($input['paid_usage_months'] ?? 0);
        $whitelistCost = $baseTotal * 0.30 * (int) ($input['whitelisting_months'] ?? 0);
        $grandTotal = $baseTotal + $hooksCost + $rawCost + $usageCost + $whitelistCost;

        return [
            'base_total' => round($baseTotal, 2),
            'hooks_cost' => round($hooksCost, 2),
            'raw_cost' => round($rawCost, 2),
            'usage_cost' => round($usageCost, 2),
            'whitelist_cost' => round($whitelistCost, 2),
            'grand_total' => round($grandTotal, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Total Package Quote', 'value' => DecimalMath::formatCurrency($result['grand_total'], 'USD'), 'accent' => 'primary'],
                ['label' => 'Base Production', 'value' => DecimalMath::formatCurrency($result['base_total'], 'USD'), 'accent' => 'body'],
                ['label' => 'Licensing & Add-ons', 'value' => DecimalMath::formatCurrency($result['grand_total'] - $result['base_total'], 'USD'), 'accent' => 'success'],
            ],
            'table' => [
                'title' => 'Quote Line Items',
                'headers' => ['Item', 'Amount'],
                'rows' => [
                    ['Base UGC Videos', DecimalMath::formatCurrency($result['base_total'], 'USD')],
                    ['Extra Hook Variations', DecimalMath::formatCurrency($result['hooks_cost'], 'USD')],
                    ['Raw Footage', DecimalMath::formatCurrency($result['raw_cost'], 'USD')],
                    ['Paid Ad Usage Rights', DecimalMath::formatCurrency($result['usage_cost'], 'USD')],
                    ['Whitelisting / Spark Ads', DecimalMath::formatCurrency($result['whitelist_cost'], 'USD')],
                ],
            ],
        ];
    }
}
