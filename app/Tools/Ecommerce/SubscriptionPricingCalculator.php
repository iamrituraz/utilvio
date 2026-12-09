<?php

namespace App\Tools\Ecommerce;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class SubscriptionPricingCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'subscription-pricing-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Subscription Pricing & LTV:CAC Calculator',
            'short_description' => 'Analyze SaaS/subscription unit economics: gross-margin-adjusted LTV, CAC payback months, LTV:CAC ratio, and churn sensitivity.',
            'category' => 'business-tools',
            'tool_type' => 'calculator',
            'icon' => 'repeat',
            'methodology' => "Gross Margin LTV = (ARPU × Gross Margin %) / Monthly Churn Rate.\nCAC Payback (Months) = CAC / (ARPU × Gross Margin %).",
            'example_input' => ['arpu' => 49, 'gross_margin_pct' => 82, 'monthly_churn_pct' => 4, 'cac' => 320],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'arpu', 'label' => 'Monthly ARPU ($)', 'type' => 'number', 'default' => 49, 'min' => 0.01, 'step' => '0.5', 'col' => 3, 'required' => true],
            ['name' => 'gross_margin_pct', 'label' => 'Gross Margin (%)', 'type' => 'number', 'default' => 80, 'min' => 1, 'max' => 100, 'col' => 3, 'required' => true],
            ['name' => 'monthly_churn_pct', 'label' => 'Monthly Logo Churn (%)', 'type' => 'number', 'default' => 5, 'min' => 0.1, 'max' => 100, 'step' => '0.1', 'col' => 3, 'required' => true],
            ['name' => 'cac', 'label' => 'Customer Acquisition Cost ($)', 'type' => 'number', 'default' => 250, 'min' => 0, 'step' => '1', 'col' => 3, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'arpu' => ['required', 'numeric', 'min:0.01'],
            'gross_margin_pct' => ['required', 'numeric', 'min:1', 'max:100'],
            'monthly_churn_pct' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'cac' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $arpu = (float) $input['arpu'];
        $gm = (float) $input['gross_margin_pct'] / 100;
        $churn = (float) $input['monthly_churn_pct'] / 100;
        $cac = (float) $input['cac'];

        $monthlyGm = $arpu * $gm;
        $ltv = $monthlyGm / $churn;
        $paybackMonths = $monthlyGm > 0 ? $cac / $monthlyGm : 0;
        $ltvCac = $cac > 0 ? $ltv / $cac : 0;

        return [
            'ltv' => round($ltv, 2),
            'payback_months' => round($paybackMonths, 1),
            'ltv_cac_ratio' => round($ltvCac, 2),
            'avg_lifespan_months' => round(1 / $churn, 1),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Gross Margin LTV', 'value' => DecimalMath::formatCurrency($result['ltv'], 'USD'), 'accent' => 'primary'],
                ['label' => 'LTV : CAC Ratio', 'value' => $result['ltv_cac_ratio'].'x', 'accent' => $result['ltv_cac_ratio'] >= 3 ? 'success' : 'warning'],
                ['label' => 'CAC Payback Period', 'value' => $result['payback_months'].' months', 'accent' => 'body'],
                ['label' => 'Avg Customer Lifespan', 'value' => $result['avg_lifespan_months'].' months', 'accent' => 'body'],
            ],
        ];
    }
}
