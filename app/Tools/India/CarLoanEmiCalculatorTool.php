<?php

namespace App\Tools\India;

use App\Services\CalculatorEngine\DecimalMath;
use App\Services\CalculatorEngine\FinanceMath;
use App\Tools\AbstractTool;

class CarLoanEmiCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'car-loan-emi-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Car Loan EMI Calculator',
            'short_description' => 'Calculate monthly auto loan EMI, total interest, and on-road financing cost after down payment.',
            'category' => 'india-calculators',
            'tool_type' => 'india',
            'icon' => 'car',
            'methodology' => 'Financed Principal = On-Road Price - Down Payment. Applies monthly reducing-balance EMI amortization.',
            'example_input' => ['on_road_price' => 1200000, 'down_payment' => 250000, 'annual_rate_pct' => 9.25, 'tenure_months' => 60],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'on_road_price', 'label' => 'Car On-Road Price (₹)', 'type' => 'number', 'default' => 1000000, 'min' => 1, 'col' => 3, 'required' => true],
            ['name' => 'down_payment', 'label' => 'Down Payment (₹)', 'type' => 'number', 'default' => 200000, 'min' => 0, 'col' => 3, 'required' => true],
            ['name' => 'annual_rate_pct', 'label' => 'Interest Rate (% p.a.)', 'type' => 'number', 'default' => 9.0, 'min' => 0, 'max' => 35, 'step' => '0.1', 'col' => 3, 'required' => true],
            ['name' => 'tenure_months', 'label' => 'Tenure (Months)', 'type' => 'number', 'default' => 60, 'min' => 6, 'max' => 96, 'col' => 3, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'on_road_price' => ['required', 'numeric', 'min:1'],
            'down_payment' => ['required', 'numeric', 'min:0', 'lt:on_road_price'],
            'annual_rate_pct' => ['required', 'numeric', 'min:0', 'max:35'],
            'tenure_months' => ['required', 'integer', 'min:1', 'max:120'],
        ];
    }

    public function execute(array $input): array
    {
        $principal = (float) $input['on_road_price'] - (float) $input['down_payment'];
        $emi = FinanceMath::computeLoanEmi($principal, (float) $input['annual_rate_pct'], (int) $input['tenure_months']);

        return array_merge($emi, ['loan_principal' => round($principal, 2)]);
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Monthly Car EMI', 'value' => DecimalMath::formatCurrency($result['monthly_emi'], 'INR'), 'accent' => 'primary'],
                ['label' => 'Loan Principal', 'value' => DecimalMath::formatCurrency($result['loan_principal'], 'INR'), 'accent' => 'body'],
                ['label' => 'Total Interest', 'value' => DecimalMath::formatCurrency($result['total_interest'], 'INR'), 'accent' => 'warning'],
                ['label' => 'Total Loan Payment', 'value' => DecimalMath::formatCurrency($result['total_payment'], 'INR'), 'accent' => 'success'],
            ],
        ];
    }
}
