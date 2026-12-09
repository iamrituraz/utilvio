<?php

namespace App\Tools\Ecommerce;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class SaasRevenueForecastCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'saas-revenue-forecast-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'SaaS Revenue Forecast Calculator',
            'short_description' => 'Project 12-month SaaS MRR, ARR, churned MRR, and expansion growth curve.',
            'category' => 'business-tools',
            'tool_type' => 'calculator',
            'icon' => 'trending-up',
            'is_trending' => true,
            'methodology' => 'Ending MRR(t) = Starting MRR(t) × (1 - Churn% + Expansion%) + New Monthly MRR.',
            'example_input' => ['starting_mrr' => 15000, 'new_mrr_per_month' => 3500, 'monthly_churn_pct' => 3.5, 'expansion_pct' => 1.5],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'starting_mrr', 'label' => 'Starting MRR ($)', 'type' => 'number', 'default' => 10000, 'min' => 0, 'col' => 3, 'required' => true],
            ['name' => 'new_mrr_per_month', 'label' => 'New MRR Added / Mo ($)', 'type' => 'number', 'default' => 2500, 'min' => 0, 'col' => 3, 'required' => true],
            ['name' => 'monthly_churn_pct', 'label' => 'Monthly MRR Churn (%)', 'type' => 'number', 'default' => 4, 'min' => 0, 'max' => 100, 'step' => '0.1', 'col' => 3],
            ['name' => 'expansion_pct', 'label' => 'Monthly Expansion (%)', 'type' => 'number', 'default' => 1, 'min' => 0, 'max' => 100, 'step' => '0.1', 'col' => 3],
        ];
    }

    protected function rules(): array
    {
        return [
            'starting_mrr' => ['required', 'numeric', 'min:0'],
            'new_mrr_per_month' => ['required', 'numeric', 'min:0'],
            'monthly_churn_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'expansion_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function execute(array $input): array
    {
        $mrr = (float) $input['starting_mrr'];
        $newMrr = (float) $input['new_mrr_per_month'];
        $churn = (float) ($input['monthly_churn_pct'] ?? 0) / 100;
        $expansion = (float) ($input['expansion_pct'] ?? 0) / 100;

        $months = [];
        $cumRev = 0.0;
        for ($i = 1; $i <= 12; $i++) {
            $lost = $mrr * $churn;
            $expanded = $mrr * $expansion;
            $mrr = max(0.0, $mrr - $lost + $expanded + $newMrr);
            $cumRev += $mrr;
            $months[] = [
                'month' => $i,
                'mrr' => round($mrr, 2),
                'arr' => round($mrr * 12, 2),
                'churned' => round($lost, 2),
            ];
        }

        return [
            'month_12_mrr' => $months[11]['mrr'],
            'month_12_arr' => $months[11]['arr'],
            'cumulative_12m_revenue' => round($cumRev, 2),
            'months' => $months,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Month 12 MRR', 'value' => DecimalMath::formatCurrency($result['month_12_mrr'], 'USD'), 'accent' => 'primary'],
                ['label' => 'Month 12 ARR', 'value' => DecimalMath::formatCurrency($result['month_12_arr'], 'USD'), 'accent' => 'success'],
                ['label' => '12-Month Cumulative Cash', 'value' => DecimalMath::formatCurrency($result['cumulative_12m_revenue'], 'USD'), 'accent' => 'body'],
            ],
            'chart' => [
                'type' => 'line',
                'labels' => array_map(fn ($m) => 'M'.$m['month'], $result['months']),
                'datasets' => [[
                    'label' => 'Projected MRR ($)',
                    'data' => array_map(fn ($m) => $m['mrr'], $result['months']),
                    'borderColor' => '#4f46e5',
                    'tension' => 0.3,
                ]],
            ],
            'table' => [
                'title' => '12-Month SaaS Forecast',
                'headers' => ['Month', 'Ending MRR', 'Run-Rate ARR', 'Churned MRR'],
                'rows' => array_map(fn ($m) => [
                    'Month '.$m['month'],
                    DecimalMath::formatCurrency($m['mrr'], 'USD'),
                    DecimalMath::formatCurrency($m['arr'], 'USD'),
                    DecimalMath::formatCurrency($m['churned'], 'USD'),
                ], $result['months']),
            ],
        ];
    }
}
