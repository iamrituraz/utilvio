<?php

namespace App\Tools\India;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class EvChargingCostCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'ev-charging-cost-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'EV Charging Cost & Petrol Savings Calculator',
            'short_description' => 'Calculate electric vehicle per-km running cost, monthly electricity bill impact, and fuel savings vs petrol/diesel vehicles.',
            'category' => 'india-calculators',
            'tool_type' => 'india',
            'icon' => 'battery-charging',
            'methodology' => 'EV Monthly Energy = (Monthly km / Efficiency km per kWh) × 1.12 (12% charger loss). Compares against petrol fuel spend at local fuel prices.',
            'example_input' => ['currency' => 'INR', 'monthly_km' => 1200, 'ev_efficiency_km_kwh' => 7.0, 'electricity_tariff' => 7.5, 'ice_mileage_km_l' => 16, 'fuel_price' => 102],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'currency', 'label' => 'Currency', 'type' => 'select', 'options' => ['INR' => 'INR (₹)', 'USD' => 'USD ($)', 'EUR' => 'EUR (€)', 'GBP' => 'GBP (£)'], 'default' => 'INR', 'col' => 4],
            ['name' => 'monthly_km', 'label' => 'Monthly Driving Distance (km)', 'type' => 'number', 'default' => 1000, 'min' => 1, 'col' => 4, 'required' => true],
            ['name' => 'ev_efficiency_km_kwh', 'label' => 'EV Efficiency (km / kWh)', 'type' => 'number', 'default' => 6.5, 'min' => 1, 'step' => '0.5', 'col' => 4, 'required' => true],
            ['name' => 'electricity_tariff', 'label' => 'Electricity Rate (/ kWh)', 'type' => 'number', 'default' => 7.5, 'min' => 0, 'step' => '0.25', 'col' => 4, 'required' => true],
            ['name' => 'ice_mileage_km_l', 'label' => 'Petrol Car Mileage (km / L)', 'type' => 'number', 'default' => 15, 'min' => 1, 'step' => '0.5', 'col' => 4],
            ['name' => 'fuel_price', 'label' => 'Petrol Price (/ Liter)', 'type' => 'number', 'default' => 100, 'min' => 0, 'step' => '0.5', 'col' => 4],
        ];
    }

    protected function rules(): array
    {
        return [
            'currency' => ['required', 'in:INR,USD,EUR,GBP'],
            'monthly_km' => ['required', 'numeric', 'min:1'],
            'ev_efficiency_km_kwh' => ['required', 'numeric', 'min:0.5'],
            'electricity_tariff' => ['required', 'numeric', 'min:0'],
            'ice_mileage_km_l' => ['nullable', 'numeric', 'min:0.5'],
            'fuel_price' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $km = (float) $input['monthly_km'];
        $kwhNeeded = ($km / (float) $input['ev_efficiency_km_kwh']) * 1.12;
        $evCost = $kwhNeeded * (float) $input['electricity_tariff'];
        $petrolCost = ($km / (float) ($input['ice_mileage_km_l'] ?? 15)) * (float) ($input['fuel_price'] ?? 100);

        return [
            'currency' => $input['currency'],
            'monthly_kwh' => round($kwhNeeded, 1),
            'ev_monthly_cost' => round($evCost, 2),
            'ev_cost_per_km' => round($evCost / $km, 2),
            'petrol_monthly_cost' => round($petrolCost, 2),
            'monthly_savings' => round($petrolCost - $evCost, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        $c = $result['currency'];

        return [
            'summary' => [
                ['label' => 'EV Charging Cost / Mo', 'value' => DecimalMath::formatCurrency($result['ev_monthly_cost'], $c), 'accent' => 'primary'],
                ['label' => 'EV Cost / km', 'value' => DecimalMath::formatCurrency($result['ev_cost_per_km'], $c), 'accent' => 'body'],
                ['label' => 'Petrol Cost / Mo', 'value' => DecimalMath::formatCurrency($result['petrol_monthly_cost'], $c), 'accent' => 'warning'],
                ['label' => 'Monthly Fuel Savings', 'value' => DecimalMath::formatCurrency($result['monthly_savings'], $c), 'accent' => 'success'],
            ],
        ];
    }
}
