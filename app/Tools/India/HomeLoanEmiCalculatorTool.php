<?php

namespace App\Tools\India;

use App\Services\CalculatorEngine\DecimalMath;
use App\Services\CalculatorEngine\FinanceMath;
use App\Tools\AbstractTool;

class HomeLoanEmiCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'home-loan-emi-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Home Loan EMI Calculator',
            'short_description' => 'Calculate home loan monthly EMI from property price, down payment, interest rate, and tenure up to 30 years.',
            'category' => 'india-calculators',
            'tool_type' => 'india',
            'icon' => 'home',
            'is_popular' => true,
            'methodology' => 'Loan Principal = Property Value - Down Payment. Computes monthly EMI, total interest payable, and LTV ratio.',
            'example_input' => ['property_price' => 7500000, 'down_payment' => 1500000, 'annual_rate_pct' => 8.65, 'tenure_years' => 20],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'property_price', 'label' => 'Property Price (₹)', 'type' => 'number', 'default' => 6000000, 'min' => 1, 'col' => 3, 'required' => true],
            ['name' => 'down_payment', 'label' => 'Down Payment (₹)', 'type' => 'number', 'default' => 1200000, 'min' => 0, 'col' => 3, 'required' => true],
            ['name' => 'annual_rate_pct', 'label' => 'Interest Rate (% p.a.)', 'type' => 'number', 'default' => 8.5, 'min' => 0, 'max' => 30, 'step' => '0.05', 'col' => 3, 'required' => true],
            ['name' => 'tenure_years', 'label' => 'Tenure (Years)', 'type' => 'number', 'default' => 20, 'min' => 1, 'max' => 30, 'col' => 3, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'property_price' => ['required', 'numeric', 'min:1'],
            'down_payment' => ['required', 'numeric', 'min:0', 'lt:property_price'],
            'annual_rate_pct' => ['required', 'numeric', 'min:0', 'max:35'],
            'tenure_years' => ['required', 'integer', 'min:1', 'max:35'],
        ];
    }

    public function execute(array $input): array
    {
        $principal = (float) $input['property_price'] - (float) $input['down_payment'];
        $emi = FinanceMath::computeLoanEmi($principal, (float) $input['annual_rate_pct'], (int) $input['tenure_years'] * 12);

        return array_merge($emi, [
            'loan_principal' => round($principal, 2),
            'ltv_pct' => round(($principal / (float) $input['property_price']) * 100, 1),
        ]);
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Monthly Home Loan EMI', 'value' => DecimalMath::formatCurrency($result['monthly_emi'], 'INR'), 'accent' => 'primary'],
                ['label' => 'Loan Amount (LTV '.$result['ltv_pct'].'%)', 'value' => DecimalMath::formatCurrency($result['loan_principal'], 'INR'), 'accent' => 'body'],
                ['label' => 'Total Interest', 'value' => DecimalMath::formatCurrency($result['total_interest'], 'INR'), 'accent' => 'warning'],
                ['label' => 'Total Repayment', 'value' => DecimalMath::formatCurrency($result['total_payment'], 'INR'), 'accent' => 'success'],
            ],
            'chart' => [
                'type' => 'doughnut',
                'labels' => ['Loan Principal', 'Total Interest'],
                'datasets' => [['data' => [$result['loan_principal'], $result['total_interest']], 'backgroundColor' => ['#4f46e5', '#f59e0b']]],
            ],
        ];
    }
}
