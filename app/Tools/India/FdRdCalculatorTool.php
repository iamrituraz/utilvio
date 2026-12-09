<?php

namespace App\Tools\India;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class FdRdCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'fd-rd-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'FD & RD Maturity Calculator',
            'short_description' => 'Calculate Fixed Deposit (quarterly compounded) and Recurring Deposit maturity amounts and interest earned.',
            'category' => 'india-calculators',
            'tool_type' => 'india',
            'icon' => 'piggy-bank',
            'methodology' => 'FD uses standard Indian bank quarterly compounding A = P × (1 + r/4)^(4t). RD compounds monthly deposits at quarterly frequency.',
            'example_input' => ['deposit_type' => 'fd', 'amount' => 500000, 'annual_rate_pct' => 7.25, 'years' => 5],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'deposit_type', 'label' => 'Deposit Type', 'type' => 'select', 'options' => ['fd' => 'Fixed Deposit (Lump Sum)', 'rd' => 'Recurring Deposit (Monthly)'], 'default' => 'fd', 'col' => 3],
            ['name' => 'amount', 'label' => 'Principal / Monthly Deposit (₹)', 'type' => 'number', 'default' => 100000, 'min' => 100, 'col' => 3, 'required' => true],
            ['name' => 'annual_rate_pct', 'label' => 'Interest Rate (% p.a.)', 'type' => 'number', 'default' => 7.0, 'min' => 0, 'max' => 25, 'step' => '0.05', 'col' => 3, 'required' => true],
            ['name' => 'years', 'label' => 'Tenure (Years)', 'type' => 'number', 'default' => 5, 'min' => 1, 'max' => 30, 'col' => 3, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'deposit_type' => ['required', 'in:fd,rd'],
            'amount' => ['required', 'numeric', 'min:1'],
            'annual_rate_pct' => ['required', 'numeric', 'min:0', 'max:25'],
            'years' => ['required', 'integer', 'min:1', 'max:30'],
        ];
    }

    public function execute(array $input): array
    {
        $amt = (float) $input['amount'];
        $r = (float) $input['annual_rate_pct'] / 100;
        $years = (int) $input['years'];

        if ($input['deposit_type'] === 'fd') {
            $principal = $amt;
            $maturity = $amt * ((1 + ($r / 4)) ** (4 * $years));
        } else {
            $months = $years * 12;
            $principal = $amt * $months;
            $maturity = 0.0;
            $qRate = $r / 4;
            for ($m = 1; $m <= $months; $m++) {
                $remQuarters = ($months - $m + 1) / 3;
                $maturity += $amt * ((1 + $qRate) ** $remQuarters);
            }
        }

        return [
            'invested' => round($principal, 2),
            'interest_earned' => round($maturity - $principal, 2),
            'maturity_amount' => round($maturity, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Total Deposited', 'value' => DecimalMath::formatCurrency($result['invested'], 'INR'), 'accent' => 'body'],
                ['label' => 'Total Interest Earned', 'value' => DecimalMath::formatCurrency($result['interest_earned'], 'INR'), 'accent' => 'success'],
                ['label' => 'Maturity Value', 'value' => DecimalMath::formatCurrency($result['maturity_amount'], 'INR'), 'accent' => 'primary'],
            ],
        ];
    }
}
