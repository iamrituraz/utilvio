<?php

namespace App\Tools\India;

use App\Services\CalculatorEngine\DecimalMath;
use App\Services\CalculatorEngine\FinanceMath;
use App\Tools\AbstractTool;

class PersonalLoanCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'personal-loan-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Personal Loan EMI & Fee Calculator',
            'short_description' => 'Calculate personal loan monthly EMI, processing fee cost, total interest, and net disbursed amount.',
            'category' => 'india-calculators',
            'tool_type' => 'india',
            'icon' => 'wallet',
            'methodology' => 'Computes reducing-balance EMI plus upfront processing fee (excl. GST) to show true total borrowing cost.',
            'example_input' => ['principal' => 500000, 'annual_rate_pct' => 12.5, 'tenure_months' => 36, 'processing_fee_pct' => 1.5],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'principal', 'label' => 'Loan Amount (₹)', 'type' => 'number', 'default' => 300000, 'min' => 1, 'col' => 3, 'required' => true],
            ['name' => 'annual_rate_pct', 'label' => 'Interest Rate (% p.a.)', 'type' => 'number', 'default' => 12.0, 'min' => 0, 'max' => 45, 'step' => '0.1', 'col' => 3, 'required' => true],
            ['name' => 'tenure_months', 'label' => 'Tenure (Months)', 'type' => 'number', 'default' => 36, 'min' => 3, 'max' => 84, 'col' => 3, 'required' => true],
            ['name' => 'processing_fee_pct', 'label' => 'Processing Fee (%)', 'type' => 'number', 'default' => 1.5, 'min' => 0, 'max' => 10, 'step' => '0.1', 'col' => 3],
        ];
    }

    protected function rules(): array
    {
        return [
            'principal' => ['required', 'numeric', 'min:1'],
            'annual_rate_pct' => ['required', 'numeric', 'min:0', 'max:50'],
            'tenure_months' => ['required', 'integer', 'min:1', 'max:120'],
            'processing_fee_pct' => ['nullable', 'numeric', 'min:0', 'max:15'],
        ];
    }

    public function execute(array $input): array
    {
        $principal = (float) $input['principal'];
        $emi = FinanceMath::computeLoanEmi($principal, (float) $input['annual_rate_pct'], (int) $input['tenure_months']);
        $procFee = $principal * ((float) ($input['processing_fee_pct'] ?? 0) / 100);

        return array_merge($emi, [
            'processing_fee' => round($procFee, 2),
            'net_disbursed' => round($principal - $procFee, 2),
            'total_cost_incl_fee' => round($emi['total_payment'] + $procFee, 2),
        ]);
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Monthly EMI', 'value' => DecimalMath::formatCurrency($result['monthly_emi'], 'INR'), 'accent' => 'primary'],
                ['label' => 'Processing Fee', 'value' => DecimalMath::formatCurrency($result['processing_fee'], 'INR'), 'accent' => 'warning'],
                ['label' => 'Total Interest', 'value' => DecimalMath::formatCurrency($result['total_interest'], 'INR'), 'accent' => 'warning'],
                ['label' => 'Total Outflow (incl. Fee)', 'value' => DecimalMath::formatCurrency($result['total_cost_incl_fee'], 'INR'), 'accent' => 'success'],
            ],
        ];
    }
}
