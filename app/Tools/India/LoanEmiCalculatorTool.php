<?php

namespace App\Tools\India;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class LoanEmiCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'loan-emi-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Loan EMI & Amortization Calculator',
            'short_description' => 'Calculate monthly loan EMI, total interest payable, principal-to-interest ratio, and yearly amortization schedule.',
            'category' => 'india-calculators',
            'tool_type' => 'calculator',
            'icon' => 'landmark',
            'is_featured' => true,
            'is_popular' => true,
            'methodology' => "EMI = [P × r × (1 + r)^n] / [(1 + r)^n - 1], where P = Principal, r = Annual Rate / (12 × 100), n = Tenure in Months.\nIf interest rate is 0%, EMI = P / n.",
            'example_input' => [
                'currency' => 'INR',
                'principal' => 5000000,
                'annual_rate_pct' => 8.5,
                'tenure_years' => 20,
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'currency', 'label' => 'Currency', 'type' => 'select', 'options' => ['INR' => 'INR (₹)', 'USD' => 'USD ($)', 'GBP' => 'GBP (£)', 'EUR' => 'EUR (€)'], 'default' => 'INR', 'col' => 3],
            ['name' => 'principal', 'label' => 'Loan Amount (Principal)', 'type' => 'number', 'default' => 2500000, 'min' => 1, 'step' => '100', 'col' => 3, 'required' => true],
            ['name' => 'annual_rate_pct', 'label' => 'Interest Rate (% p.a.)', 'type' => 'number', 'default' => 8.5, 'min' => 0, 'max' => 50, 'step' => '0.05', 'col' => 3, 'required' => true],
            ['name' => 'tenure_years', 'label' => 'Loan Tenure (Years)', 'type' => 'number', 'default' => 20, 'min' => 1, 'max' => 40, 'step' => 1, 'col' => 3, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'currency' => ['required', 'in:INR,USD,GBP,EUR'],
            'principal' => ['required', 'numeric', 'min:1'],
            'annual_rate_pct' => ['required', 'numeric', 'min:0', 'max:60'],
            'tenure_years' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function execute(array $input): array
    {
        $principal = (float) $input['principal'];
        $annualRate = (float) $input['annual_rate_pct'];
        $months = (int) $input['tenure_years'] * 12;

        $monthlyRate = $annualRate / 1200;

        if ($monthlyRate <= 0.0) {
            $emi = $principal / $months;
        } else {
            $factor = (1 + $monthlyRate) ** $months;
            $emi = ($principal * $monthlyRate * $factor) / ($factor - 1);
        }

        $totalPayment = $emi * $months;
        $totalInterest = $totalPayment - $principal;

        // Build yearly amortization schedule
        $balance = $principal;
        $schedule = [];
        for ($year = 1; $year <= (int) $input['tenure_years']; $year++) {
            $yrPrincipal = 0.0;
            $yrInterest = 0.0;
            for ($m = 1; $m <= 12; $m++) {
                $interest = $balance * $monthlyRate;
                $principalPaid = min($balance, $emi - $interest);
                $balance = max(0.0, $balance - $principalPaid);
                $yrPrincipal += $principalPaid;
                $yrInterest += $interest;
            }
            $schedule[] = [
                'year' => $year,
                'principal_paid' => round($yrPrincipal, 2),
                'interest_paid' => round($yrInterest, 2),
                'ending_balance' => round($balance, 2),
            ];
        }

        return [
            'currency' => $input['currency'],
            'principal' => round($principal, 2),
            'months' => $months,
            'monthly_emi' => round($emi, 2),
            'total_interest' => round($totalInterest, 2),
            'total_payment' => round($totalPayment, 2),
            'interest_share_pct' => $totalPayment > 0 ? round(($totalInterest / $totalPayment) * 100, 1) : 0.0,
            'schedule' => $schedule,
        ];
    }

    public function formatOutput(array $result): array
    {
        $cur = $result['currency'];

        return [
            'summary' => [
                ['label' => 'Monthly EMI', 'value' => DecimalMath::formatCurrency($result['monthly_emi'], $cur), 'accent' => 'primary'],
                ['label' => 'Principal Amount', 'value' => DecimalMath::formatCurrency($result['principal'], $cur), 'accent' => 'body'],
                ['label' => 'Total Interest', 'value' => DecimalMath::formatCurrency($result['total_interest'], $cur), 'accent' => 'warning'],
                ['label' => 'Total Payable', 'value' => DecimalMath::formatCurrency($result['total_payment'], $cur), 'accent' => 'success'],
                ['label' => 'Interest Share', 'value' => number_format($result['interest_share_pct'], 1).'%', 'accent' => 'body'],
            ],
            'chart' => [
                'type' => 'doughnut',
                'labels' => ['Principal Amount', 'Total Interest'],
                'datasets' => [[
                    'data' => [$result['principal'], $result['total_interest']],
                    'backgroundColor' => ['#4f46e5', '#f59e0b'],
                ]],
            ],
            'table' => [
                'title' => 'Year-by-Year Amortization Schedule',
                'headers' => ['Year', 'Principal Paid', 'Interest Paid', 'Ending Balance'],
                'rows' => array_map(fn ($r) => [
                    'Year '.$r['year'],
                    DecimalMath::formatCurrency($r['principal_paid'], $cur),
                    DecimalMath::formatCurrency($r['interest_paid'], $cur),
                    DecimalMath::formatCurrency($r['ending_balance'], $cur),
                ], $result['schedule']),
            ],
        ];
    }
}
