<?php

namespace App\Tools\India;

use App\Services\CalculatorEngine\DecimalMath;
use App\Services\CalculatorEngine\FinanceMath;
use App\Tools\AbstractTool;

class FreelancerIncomeTaxIndiaTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'freelancer-income-tax-india';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Indian Freelancer Income & Section 44ADA Tax Estimator',
            'short_description' => 'Estimate Indian freelancer/consultant income tax under Section 44ADA (50% presumptive income) vs actual expenses.',
            'category' => 'india-calculators',
            'tool_type' => 'india',
            'icon' => 'briefcase',
            'methodology' => 'Under Section 44ADA (for eligible professionals up to ₹75L gross receipts), 50% of gross receipts is deemed taxable profit before Chapter VI-A deductions and New/Old Regime slab rates.',
            'example_input' => ['gross_receipts' => 2400000, 'use_44ada' => true, 'actual_expenses' => 300000, 'regime' => 'new'],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'gross_receipts', 'label' => 'Annual Gross Receipts (₹)', 'type' => 'number', 'default' => 2000000, 'min' => 0, 'step' => 5000, 'col' => 4, 'required' => true],
            ['name' => 'actual_expenses', 'label' => 'Actual Business Expenses (₹)', 'type' => 'number', 'default' => 250000, 'min' => 0, 'col' => 4],
            ['name' => 'regime', 'label' => 'Tax Regime', 'type' => 'select', 'options' => ['new' => 'New Tax Regime', 'old' => 'Old Tax Regime'], 'default' => 'new', 'col' => 4],
            ['name' => 'use_44ada', 'label' => 'Apply Section 44ADA (50% Presumptive Profit)', 'type' => 'checkbox', 'default' => true, 'col' => 12],
        ];
    }

    protected function rules(): array
    {
        return [
            'gross_receipts' => ['required', 'numeric', 'min:0'],
            'actual_expenses' => ['nullable', 'numeric', 'min:0'],
            'regime' => ['required', 'in:new,old'],
            'use_44ada' => ['nullable', 'boolean'],
        ];
    }

    public function execute(array $input): array
    {
        $gross = (float) $input['gross_receipts'];
        $taxable = ! empty($input['use_44ada'])
            ? $gross * 0.50
            : max(0, $gross - (float) ($input['actual_expenses'] ?? 0));

        $tax = $input['regime'] === 'new'
            ? FinanceMath::computeNewRegimeTaxIndia($taxable)
            : FinanceMath::computeOldRegimeTaxIndia($taxable);

        $netAfterTax = max(0, $gross - (empty($input['use_44ada']) ? (float) ($input['actual_expenses'] ?? 0) : 0) - $tax['total_tax']);

        return [
            'gross_receipts' => round($gross, 2),
            'taxable_profit' => round($taxable, 2),
            'total_tax' => $tax['total_tax'],
            'effective_tax_pct' => $gross > 0 ? round(($tax['total_tax'] / $gross) * 100, 2) : 0.0,
            'net_take_home' => round($netAfterTax, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Taxable Profit', 'value' => DecimalMath::formatCurrency($result['taxable_profit'], 'INR'), 'accent' => 'body'],
                ['label' => 'Total Tax + 4% Cess', 'value' => DecimalMath::formatCurrency($result['total_tax'], 'INR'), 'accent' => 'warning'],
                ['label' => 'Effective Tax on Gross', 'value' => $result['effective_tax_pct'].'%', 'accent' => 'primary'],
                ['label' => 'Net Post-Tax Income', 'value' => DecimalMath::formatCurrency($result['net_take_home'], 'INR'), 'accent' => 'success'],
            ],
        ];
    }
}
