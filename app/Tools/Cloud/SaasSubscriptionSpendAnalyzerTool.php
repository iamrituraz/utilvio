<?php

namespace App\Tools\Cloud;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class SaasSubscriptionSpendAnalyzerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'saas-subscription-spend-analyzer';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'SaaS Subscription Spend & Seat Waste Analyzer',
            'short_description' => 'Audit company SaaS tool spend, calculate annualized run-rate, and uncover savings from unused or underutilized seats.',
            'category' => 'cloud-finops',
            'tool_type' => 'cloud',
            'icon' => 'credit-card',
            'methodology' => 'Parses "Tool, Seats Paid, Active Users, Price/Seat/Month" lines to quantify total SaaS spend and potential unused-seat savings.',
            'example_input' => [
                'subscriptions' => "GitHub Enterprise, 25, 22, 21\nSlack Business+, 30, 26, 12.50\nFigma Organization, 12, 7, 45\nMonitoring Pro, 10, 6, 35",
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'subscriptions', 'label' => 'Subscriptions (Tool, Paid Seats, Active Users, $/Seat/Mo)', 'type' => 'textarea', 'rows' => 6, 'default' => "GitHub, 20, 18, 21\nFigma, 10, 6, 45", 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return ['subscriptions' => ['required', 'string', 'max:100000']];
    }

    public function execute(array $input): array
    {
        $rows = [];
        $monthlyTotal = 0.0;
        $monthlyWaste = 0.0;

        foreach (preg_split('/\r\n|\r|\n/', trim($input['subscriptions'])) ?: [] as $line) {
            $parts = array_map('trim', explode(',', $line));
            if (count($parts) < 4) {
                continue;
            }
            $name = $parts[0];
            $paid = max(0, (int) $parts[1]);
            $active = max(0, min($paid, (int) $parts[2]));
            $price = max(0.0, (float) $parts[3]);

            $spend = $paid * $price;
            $waste = ($paid - $active) * $price;
            $monthlyTotal += $spend;
            $monthlyWaste += $waste;

            $rows[] = [$name, $paid, $active, DecimalMath::formatCurrency($spend, 'USD'), DecimalMath::formatCurrency($waste, 'USD')];
        }

        return [
            'tool_count' => count($rows),
            'monthly_spend' => round($monthlyTotal, 2),
            'annual_spend' => round($monthlyTotal * 12, 2),
            'monthly_waste' => round($monthlyWaste, 2),
            'annual_savings_potential' => round($monthlyWaste * 12, 2),
            'rows' => $rows,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Monthly SaaS Spend', 'value' => DecimalMath::formatCurrency($result['monthly_spend'], 'USD'), 'accent' => 'primary'],
                ['label' => 'Annualized Spend', 'value' => DecimalMath::formatCurrency($result['annual_spend'], 'USD'), 'accent' => 'body'],
                ['label' => 'Unused Seat Waste / Mo', 'value' => DecimalMath::formatCurrency($result['monthly_waste'], 'USD'), 'accent' => 'warning'],
                ['label' => 'Annual Savings Potential', 'value' => DecimalMath::formatCurrency($result['annual_savings_potential'], 'USD'), 'accent' => 'success'],
            ],
            'table' => [
                'title' => 'SaaS Portfolio Audit',
                'headers' => ['Tool', 'Paid Seats', 'Active Seats', 'Monthly Cost', 'Unused Waste'],
                'rows' => $result['rows'],
            ],
        ];
    }
}
