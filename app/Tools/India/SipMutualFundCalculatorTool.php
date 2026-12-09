<?php

namespace App\Tools\India;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class SipMutualFundCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'sip-mutual-fund-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'SIP & Mutual Fund Calculator',
            'short_description' => 'Project Systematic Investment Plan (SIP) wealth growth with optional annual step-up %, total invested capital, and yearly Chart.js curve.',
            'category' => 'india-calculators',
            'tool_type' => 'india',
            'icon' => 'trending-up',
            'is_featured' => true,
            'is_popular' => true,
            'methodology' => 'Compounds monthly SIP installments at monthly rate (Annual Return / 1200) with optional annual step-up % increase each year.',
            'example_input' => ['monthly_sip' => 15000, 'annual_return_pct' => 12, 'years' => 15, 'step_up_pct' => 10],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'monthly_sip', 'label' => 'Monthly SIP Amount (₹)', 'type' => 'number', 'default' => 10000, 'min' => 100, 'col' => 3, 'required' => true],
            ['name' => 'annual_return_pct', 'label' => 'Expected Annual Return (%)', 'type' => 'number', 'default' => 12, 'min' => 0, 'max' => 50, 'step' => '0.5', 'col' => 3, 'required' => true],
            ['name' => 'years', 'label' => 'Investment Horizon (Years)', 'type' => 'number', 'default' => 10, 'min' => 1, 'max' => 50, 'col' => 3, 'required' => true],
            ['name' => 'step_up_pct', 'label' => 'Annual Step-Up (%)', 'type' => 'number', 'default' => 0, 'min' => 0, 'max' => 50, 'col' => 3],
        ];
    }

    protected function rules(): array
    {
        return [
            'monthly_sip' => ['required', 'numeric', 'min:1'],
            'annual_return_pct' => ['required', 'numeric', 'min:0', 'max:60'],
            'years' => ['required', 'integer', 'min:1', 'max:50'],
            'step_up_pct' => ['nullable', 'numeric', 'min:0', 'max:50'],
        ];
    }

    public function execute(array $input): array
    {
        $sip = (float) $input['monthly_sip'];
        $r = (float) $input['annual_return_pct'] / 1200;
        $stepUp = 1 + ((float) ($input['step_up_pct'] ?? 0) / 100);
        $years = (int) $input['years'];

        $invested = 0.0;
        $corpus = 0.0;
        $yearly = [];

        for ($y = 1; $y <= $years; $y++) {
            for ($m = 1; $m <= 12; $m++) {
                $corpus = ($corpus + $sip) * (1 + $r);
                $invested += $sip;
            }
            $yearly[] = ['year' => $y, 'invested' => round($invested, 2), 'corpus' => round($corpus, 2)];
            $sip *= $stepUp;
        }

        return [
            'total_invested' => round($invested, 2),
            'estimated_returns' => round($corpus - $invested, 2),
            'maturity_value' => round($corpus, 2),
            'yearly' => $yearly,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Total Invested', 'value' => DecimalMath::formatCurrency($result['total_invested'], 'INR'), 'accent' => 'body'],
                ['label' => 'Estimated Wealth Gain', 'value' => DecimalMath::formatCurrency($result['estimated_returns'], 'INR'), 'accent' => 'success'],
                ['label' => 'Maturity Value', 'value' => DecimalMath::formatCurrency($result['maturity_value'], 'INR'), 'accent' => 'primary'],
            ],
            'chart' => [
                'type' => 'line',
                'labels' => array_map(fn ($y) => 'Yr '.$y['year'], $result['yearly']),
                'datasets' => [
                    ['label' => 'Invested (₹)', 'data' => array_map(fn ($y) => $y['invested'], $result['yearly']), 'borderColor' => '#64748b'],
                    ['label' => 'Total Value (₹)', 'data' => array_map(fn ($y) => $y['corpus'], $result['yearly']), 'borderColor' => '#4f46e5'],
                ],
            ],
        ];
    }
}
