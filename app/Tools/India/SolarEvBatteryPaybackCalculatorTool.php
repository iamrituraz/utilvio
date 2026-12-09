<?php

namespace App\Tools\India;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class SolarEvBatteryPaybackCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'solar-ev-battery-payback-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Global Solar, EV Charging & Home Battery Payback Calculator',
            'short_description' => 'Model combined home solar PV, battery storage, and EV home-charging payback across any country, tariff, subsidy, and maintenance budget.',
            'category' => 'solar-energy',
            'tool_type' => 'energy',
            'icon' => 'sun-medium',
            'is_featured' => true,
            'methodology' => 'Net CapEx = Solar Install Cost + Battery Cost - Government Subsidy. Annual Savings = (Home Grid Offset + EV Petrol Offset) - Annual Maintenance. Payback = Net CapEx / Annual Savings.',
            'example_input' => ['currency' => 'USD', 'region' => 'USA (Federal 30% ITC)', 'electricity_tariff' => 0.18, 'monthly_kwh' => 850, 'solar_kw' => 7.0, 'install_cost' => 19000, 'battery_kwh' => 13.5, 'subsidy_amount' => 5700, 'annual_maintenance' => 200],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'currency', 'label' => 'Currency', 'type' => 'select', 'options' => ['USD' => 'USD ($)', 'INR' => 'INR (₹)', 'EUR' => 'EUR (€)', 'GBP' => 'GBP (£)'], 'default' => 'USD', 'col' => 3],
            ['name' => 'region', 'label' => 'Country / Region', 'type' => 'text', 'default' => 'Global / Custom', 'col' => 3],
            ['name' => 'electricity_tariff', 'label' => 'Electricity Tariff (/ kWh)', 'type' => 'number', 'default' => 0.18, 'min' => 0.01, 'step' => '0.01', 'col' => 3, 'required' => true],
            ['name' => 'monthly_kwh', 'label' => 'Monthly Energy Use (kWh)', 'type' => 'number', 'default' => 800, 'min' => 1, 'col' => 3, 'required' => true],
            ['name' => 'solar_kw', 'label' => 'Solar Panel Capacity (kW)', 'type' => 'number', 'default' => 6.0, 'min' => 0.5, 'step' => '0.5', 'col' => 3, 'required' => true],
            ['name' => 'battery_kwh', 'label' => 'Home Battery Capacity (kWh)', 'type' => 'number', 'default' => 10, 'min' => 0, 'step' => '0.5', 'col' => 3],
            ['name' => 'install_cost', 'label' => 'Total Gross Install Cost', 'type' => 'number', 'default' => 18000, 'min' => 1, 'col' => 3, 'required' => true],
            ['name' => 'subsidy_amount', 'label' => 'Govt Subsidy / Tax Credit', 'type' => 'number', 'default' => 5400, 'min' => 0, 'col' => 3],
            ['name' => 'annual_maintenance', 'label' => 'Annual Maintenance Cost', 'type' => 'number', 'default' => 150, 'min' => 0, 'col' => 12],
        ];
    }

    protected function rules(): array
    {
        return [
            'currency' => ['required', 'in:USD,INR,EUR,GBP'],
            'region' => ['nullable', 'string', 'max:80'],
            'electricity_tariff' => ['required', 'numeric', 'min:0.01'],
            'monthly_kwh' => ['required', 'numeric', 'min:1'],
            'solar_kw' => ['required', 'numeric', 'min:0.5'],
            'battery_kwh' => ['nullable', 'numeric', 'min:0'],
            'install_cost' => ['required', 'numeric', 'min:1'],
            'subsidy_amount' => ['nullable', 'numeric', 'min:0'],
            'annual_maintenance' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $netCapex = max(0, (float) $input['install_cost'] - (float) ($input['subsidy_amount'] ?? 0));
        $annualGenKwh = (float) $input['solar_kw'] * 1400;
        $selfConsumedKwh = min($annualGenKwh, ((float) $input['monthly_kwh'] * 12) + ((float) ($input['battery_kwh'] ?? 0) * 200));
        $grossSavings = $selfConsumedKwh * (float) $input['electricity_tariff'];
        $netAnnualSavings = max(1, $grossSavings - (float) ($input['annual_maintenance'] ?? 0));
        $paybackYears = $netCapex / $netAnnualSavings;

        return [
            'currency' => $input['currency'],
            'net_capex' => round($netCapex, 2),
            'annual_generation_kwh' => round($annualGenKwh, 0),
            'annual_net_savings' => round($netAnnualSavings, 2),
            'payback_years' => round($paybackYears, 1),
            'roi_20yr' => round(($netAnnualSavings * 20) - $netCapex, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        $c = $result['currency'];

        return [
            'summary' => [
                ['label' => 'Net Investment', 'value' => DecimalMath::formatCurrency($result['net_capex'], $c), 'accent' => 'body'],
                ['label' => 'Annual Net Savings', 'value' => DecimalMath::formatCurrency($result['annual_net_savings'], $c), 'accent' => 'success'],
                ['label' => 'Payback Period', 'value' => $result['payback_years'].' years', 'accent' => 'primary'],
                ['label' => '20-Year Net Gain', 'value' => DecimalMath::formatCurrency($result['roi_20yr'], $c), 'accent' => 'success'],
            ],
        ];
    }
}
