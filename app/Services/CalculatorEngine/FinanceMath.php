<?php

namespace App\Services\CalculatorEngine;

class FinanceMath
{
    public static function computeLoanEmi(float $principal, float $annualRatePct, int $months): array
    {
        $monthlyRate = $annualRatePct / 1200;
        if ($monthlyRate <= 0.0) {
            $emi = $principal / max(1, $months);
        } else {
            $factor = (1 + $monthlyRate) ** $months;
            $emi = ($principal * $monthlyRate * $factor) / ($factor - 1);
        }

        $totalPayment = $emi * $months;
        $totalInterest = $totalPayment - $principal;

        return [
            'monthly_emi' => round($emi, 2),
            'total_interest' => round($totalInterest, 2),
            'total_payment' => round($totalPayment, 2),
            'interest_share_pct' => $totalPayment > 0 ? round(($totalInterest / $totalPayment) * 100, 1) : 0.0,
        ];
    }

    /**
     * Progressive India New Tax Regime slab calculation (with 4% Health & Education Cess).
     */
    public static function computeNewRegimeTaxIndia(float $taxableIncome): array
    {
        $slabs = [
            [400000, 0.00],
            [800000, 0.05],
            [1200000, 0.10],
            [1600000, 0.15],
            [2000000, 0.20],
            [2400000, 0.25],
            [INF, 0.30],
        ];

        $slabTax = self::applySlabs($taxableIncome, $slabs);
        if ($taxableIncome <= 1200000) {
            $slabTax = 0.0; // Section 87A rebate
        }

        $cess = $slabTax * 0.04;

        return [
            'slab_tax' => round($slabTax, 2),
            'cess' => round($cess, 2),
            'total_tax' => round($slabTax + $cess, 2),
        ];
    }

    public static function computeOldRegimeTaxIndia(float $taxableIncome): array
    {
        $slabs = [
            [250000, 0.00],
            [500000, 0.05],
            [1000000, 0.20],
            [INF, 0.30],
        ];

        $slabTax = self::applySlabs($taxableIncome, $slabs);
        if ($taxableIncome <= 500000) {
            $slabTax = 0.0;
        }

        $cess = $slabTax * 0.04;

        return [
            'slab_tax' => round($slabTax, 2),
            'cess' => round($cess, 2),
            'total_tax' => round($slabTax + $cess, 2),
        ];
    }

    private static function applySlabs(float $income, array $slabs): float
    {
        $tax = 0.0;
        $prev = 0.0;
        foreach ($slabs as [$limit, $rate]) {
            if ($income <= $prev) {
                break;
            }
            $slice = min($income, $limit) - $prev;
            $tax += $slice * $rate;
            $prev = $limit;
        }

        return $tax;
    }
}
