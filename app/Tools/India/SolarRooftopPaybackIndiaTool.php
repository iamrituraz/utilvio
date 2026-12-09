<?php

namespace App\Tools\India;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class SolarRooftopPaybackIndiaTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'solar-rooftop-payback-india';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Solar Rooftop Payback Calculator India',
            'short_description' => 'Estimate residential solar system cost after PM Surya Ghar subsidy slabs, monthly generation kWh, electricity savings, and payback period.',
            'category' => 'india-calculators',
            'tool_type' => 'india',
            'icon' => 'sun',
            'methodology' => 'Applies PM Surya Ghar Muft Bijli Yojana residential subsidy reference: ₹30,000/kW up to 2kW + ₹18,000 for 3rd kW (capped at ₹78,000 for >=3kW). Assumes ~1,400 kWh/kW/year.',
            'example_input' => ['capacity_kw' => 3, 'gross_cost_per_kw' => 55000, 'tariff_inr' => 7.5, 'apply_subsidy' => true],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'capacity_kw', 'label' => 'Solar Capacity (kW)', 'type' => 'number', 'default' => 3, 'min' => 1, 'max' => 100, 'step' => '0.5', 'col' => 3, 'required' => true],
            ['name' => 'gross_cost_per_kw', 'label' => 'Install Cost / kW (₹)', 'type' => 'number', 'default' => 55000, 'min' => 10000, 'col' => 3, 'required' => true],
            ['name' => 'tariff_inr', 'label' => 'Grid Tariff (₹ / kWh)', 'type' => 'number', 'default' => 7.0, 'min' => 1, 'max' => 25, 'step' => '0.25', 'col' => 3, 'required' => true],
            ['name' => 'apply_subsidy', 'label' => 'Apply PM Surya Ghar Subsidy', 'type' => 'checkbox', 'default' => true, 'col' => 3],
        ];
    }

    protected function rules(): array
    {
        return [
            'capacity_kw' => ['required', 'numeric', 'min:0.5', 'max:500'],
            'gross_cost_per_kw' => ['required', 'numeric', 'min:1000'],
            'tariff_inr' => ['required', 'numeric', 'min:0.5'],
            'apply_subsidy' => ['nullable', 'boolean'],
        ];
    }

    public function execute(array $input): array
    {
        $kw = (float) $input['capacity_kw'];
        $gross = $kw * (float) $input['gross_cost_per_kw'];

        $subsidy = 0.0;
        if (! empty($input['apply_subsidy'])) {
            if ($kw <= 2) {
                $subsidy = $kw * 30000;
            } elseif ($kw < 3) {
                $subsidy = 60000 + (($kw - 2) * 18000);
            } else {
                $subsidy = 78000.0;
            }
        }

        $netCost = max(0, $gross - $subsidy);
        $annualKwh = $kw * 1400;
        $annualSavings = $annualKwh * (float) $input['tariff_inr'];
        $paybackYears = $annualSavings > 0 ? $netCost / $annualSavings : 0;

        return [
            'gross_cost' => round($gross, 2),
            'subsidy' => round($subsidy, 2),
            'net_cost' => round($netCost, 2),
            'annual_kwh' => round($annualKwh, 0),
            'annual_savings' => round($annualSavings, 2),
            'payback_years' => round($paybackYears, 1),
            'lifetime_25yr_savings' => round(($annualSavings * 25) - $netCost, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'PM Surya Ghar Subsidy', 'value' => DecimalMath::formatCurrency($result['subsidy'], 'INR'), 'accent' => 'success'],
                ['label' => 'Net System Cost', 'value' => DecimalMath::formatCurrency($result['net_cost'], 'INR'), 'accent' => 'primary'],
                ['label' => 'Annual Bill Savings', 'value' => DecimalMath::formatCurrency($result['annual_savings'], 'INR'), 'accent' => 'success'],
                ['label' => 'Payback Period', 'value' => $result['payback_years'].' years', 'accent' => 'primary'],
                ['label' => '25-Year Net Savings', 'value' => DecimalMath::formatCurrency($result['lifetime_25yr_savings'], 'INR'), 'accent' => 'success'],
            ],
        ];
    }
}
