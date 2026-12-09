<?php

namespace App\Tools\Creator;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class AffiliateCommissionCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'affiliate-commission-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Affiliate Commission & Earnings Calculator',
            'short_description' => 'Project monthly and 12-month affiliate earnings from traffic, click-through rate, conversion rate, AOV, and recurring commissions.',
            'category' => 'creator-tools',
            'tool_type' => 'creator',
            'icon' => 'coins',
            'methodology' => 'Monthly Conversions = Monthly Visitors × CTR × Conversion Rate. Supports one-time CPA/percentage commissions as well as recurring SaaS revenue compounding with monthly churn.',
            'example_input' => ['monthly_visitors' => 25000, 'ctr_pct' => 8, 'conversion_rate_pct' => 3.5, 'avg_order_value' => 99, 'commission_pct' => 25, 'is_recurring' => true, 'monthly_churn_pct' => 5],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'monthly_visitors', 'label' => 'Monthly Content Visitors / Views', 'type' => 'number', 'default' => 10000, 'min' => 0, 'col' => 4, 'required' => true],
            ['name' => 'ctr_pct', 'label' => 'Affiliate Link CTR (%)', 'type' => 'number', 'default' => 6, 'min' => 0, 'max' => 100, 'step' => '0.1', 'col' => 4, 'required' => true],
            ['name' => 'conversion_rate_pct', 'label' => 'Merchant Conversion Rate (%)', 'type' => 'number', 'default' => 3, 'min' => 0, 'max' => 100, 'step' => '0.1', 'col' => 4, 'required' => true],
            ['name' => 'avg_order_value', 'label' => 'Avg Order / Subscription Value ($)', 'type' => 'number', 'default' => 79, 'min' => 0, 'step' => '0.5', 'col' => 4, 'required' => true],
            ['name' => 'commission_pct', 'label' => 'Commission Rate (%)', 'type' => 'number', 'default' => 20, 'min' => 0, 'max' => 100, 'step' => '0.5', 'col' => 4, 'required' => true],
            ['name' => 'monthly_churn_pct', 'label' => 'Monthly Churn % (if Recurring)', 'type' => 'number', 'default' => 5, 'min' => 0, 'max' => 100, 'step' => '0.5', 'col' => 4],
            ['name' => 'is_recurring', 'label' => 'Recurring SaaS Commission', 'type' => 'checkbox', 'default' => false, 'col' => 12, 'help' => 'Compound monthly active referrals minus churn'],
        ];
    }

    protected function rules(): array
    {
        return [
            'monthly_visitors' => ['required', 'numeric', 'min:0'],
            'ctr_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'conversion_rate_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'avg_order_value' => ['required', 'numeric', 'min:0'],
            'commission_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'monthly_churn_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_recurring' => ['nullable', 'boolean'],
        ];
    }

    public function execute(array $input): array
    {
        $clicks = (float) $input['monthly_visitors'] * ((float) $input['ctr_pct'] / 100);
        $conversions = $clicks * ((float) $input['conversion_rate_pct'] / 100);
        $commPerSale = (float) $input['avg_order_value'] * ((float) $input['commission_pct'] / 100);
        $newMonthlyComm = $conversions * $commPerSale;

        $activeBase = 0.0;
        $retention = 1 - ((float) ($input['monthly_churn_pct'] ?? 0) / 100);
        $months = [];
        $annualTotal = 0.0;

        for ($m = 1; $m <= 12; $m++) {
            $activeBase = ! empty($input['is_recurring'])
                ? ($activeBase * $retention) + $newMonthlyComm
                : $newMonthlyComm;
            $annualTotal += $activeBase;
            $months[] = ['month' => $m, 'earnings' => round($activeBase, 2)];
        }

        return [
            'monthly_clicks' => (int) round($clicks),
            'monthly_conversions' => round($conversions, 1),
            'commission_per_sale' => round($commPerSale, 2),
            'month_1_earnings' => round($newMonthlyComm, 2),
            'month_12_earnings' => $months[11]['earnings'],
            'annual_earnings' => round($annualTotal, 2),
            'months' => $months,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Monthly Clicks', 'value' => number_format($result['monthly_clicks']), 'accent' => 'body'],
                ['label' => 'Monthly Conversions', 'value' => (string) $result['monthly_conversions'], 'accent' => 'body'],
                ['label' => 'Month 1 Earnings', 'value' => DecimalMath::formatCurrency($result['month_1_earnings'], 'USD'), 'accent' => 'primary'],
                ['label' => 'Month 12 Run-Rate', 'value' => DecimalMath::formatCurrency($result['month_12_earnings'], 'USD'), 'accent' => 'success'],
                ['label' => '12-Month Total', 'value' => DecimalMath::formatCurrency($result['annual_earnings'], 'USD'), 'accent' => 'success'],
            ],
            'chart' => [
                'type' => 'line',
                'labels' => array_map(fn ($m) => 'M'.$m['month'], $result['months']),
                'datasets' => [[
                    'label' => 'Monthly Earnings ($)',
                    'data' => array_map(fn ($m) => $m['earnings'], $result['months']),
                    'borderColor' => '#16a34a',
                    'tension' => 0.3,
                ]],
            ],
        ];
    }
}
