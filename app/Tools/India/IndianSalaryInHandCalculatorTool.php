<?php

namespace App\Tools\India;

use App\Services\CalculatorEngine\DecimalMath;
use App\Services\CalculatorEngine\FinanceMath;
use App\Tools\AbstractTool;

class IndianSalaryInHandCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'indian-salary-in-hand-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Indian Salary In-Hand Calculator',
            'short_description' => 'Estimate monthly and annual Indian take-home salary comparing New vs Old Tax Regime, EPF, Professional Tax, and deductions.',
            'category' => 'india-calculators',
            'tool_type' => 'india',
            'icon' => 'indian-rupee',
            'is_featured' => true,
            'is_popular' => true,
            'methodology' => 'Deducts Employer PF (optional part of CTC), Employee PF (12% of Basic), Professional Tax (₹2,400/yr), Standard Deduction (₹75,000 New / ₹50,000 Old), and computes Income Tax + 4% Cess.',
            'example_input' => ['annual_ctc' => 1800000, 'basic_pct' => 40, 'employer_pf_in_ctc' => true, 'annual_deductions_old' => 150000, 'regime' => 'new'],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'annual_ctc', 'label' => 'Annual CTC (₹)', 'type' => 'number', 'default' => 1200000, 'min' => 0, 'step' => 5000, 'col' => 4, 'required' => true],
            ['name' => 'basic_pct', 'label' => 'Basic Pay (% of CTC)', 'type' => 'number', 'default' => 40, 'min' => 20, 'max' => 80, 'col' => 4],
            ['name' => 'regime', 'label' => 'Tax Regime', 'type' => 'select', 'options' => ['new' => 'New Tax Regime (₹75k Std Ded)', 'old' => 'Old Tax Regime (₹50k + 80C/HRA)'], 'default' => 'new', 'col' => 4],
            ['name' => 'annual_deductions_old', 'label' => 'Old Regime Deductions 80C/80D/HRA (₹)', 'type' => 'number', 'default' => 150000, 'min' => 0, 'col' => 6],
            ['name' => 'employer_pf_in_ctc', 'label' => 'Employer EPF (12% of Basic) included in CTC', 'type' => 'checkbox', 'default' => true, 'col' => 6],
        ];
    }

    protected function rules(): array
    {
        return [
            'annual_ctc' => ['required', 'numeric', 'min:0'],
            'basic_pct' => ['required', 'numeric', 'min:10', 'max:90'],
            'regime' => ['required', 'in:new,old'],
            'annual_deductions_old' => ['nullable', 'numeric', 'min:0'],
            'employer_pf_in_ctc' => ['nullable', 'boolean'],
        ];
    }

    public function execute(array $input): array
    {
        $ctc = (float) $input['annual_ctc'];
        $basic = $ctc * ((float) $input['basic_pct'] / 100);
        $empPf = $basic * 0.12;
        $erPf = ! empty($input['employer_pf_in_ctc']) ? $empPf : 0.0;
        $grossSalary = max(0, $ctc - $erPf);
        $profTax = $ctc >= 120000 ? 2400.0 : 0.0;

        $stdDed = $input['regime'] === 'new' ? 75000.0 : 50000.0;
        $extraDed = $input['regime'] === 'old' ? (float) ($input['annual_deductions_old'] ?? 0) : 0.0;
        $taxable = max(0, $grossSalary - $stdDed - $extraDed - $profTax);

        $tax = $input['regime'] === 'new'
            ? FinanceMath::computeNewRegimeTaxIndia($taxable)
            : FinanceMath::computeOldRegimeTaxIndia($taxable);

        $annualInHand = max(0, $grossSalary - $empPf - $profTax - $tax['total_tax']);
        $monthlyInHand = $annualInHand / 12;

        return [
            'annual_ctc' => round($ctc, 2),
            'gross_salary' => round($grossSalary, 2),
            'employee_pf' => round($empPf, 2),
            'total_tax' => $tax['total_tax'],
            'annual_in_hand' => round($annualInHand, 2),
            'monthly_in_hand' => round($monthlyInHand, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Monthly In-Hand Salary', 'value' => DecimalMath::formatCurrency($result['monthly_in_hand'], 'INR'), 'accent' => 'success'],
                ['label' => 'Annual In-Hand', 'value' => DecimalMath::formatCurrency($result['annual_in_hand'], 'INR'), 'accent' => 'primary'],
                ['label' => 'Annual Income Tax + Cess', 'value' => DecimalMath::formatCurrency($result['total_tax'], 'INR'), 'accent' => 'warning'],
                ['label' => 'Employee EPF / Year', 'value' => DecimalMath::formatCurrency($result['employee_pf'], 'INR'), 'accent' => 'body'],
            ],
        ];
    }
}
