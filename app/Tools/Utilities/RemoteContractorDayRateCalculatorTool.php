<?php

namespace App\Tools\Utilities;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class RemoteContractorDayRateCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'remote-contractor-day-rate-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Remote Contractor / Freelancer Take-Home & Day-Rate Calculator',
            'short_description' => 'Convert between target annual take-home income and required billable day/hourly rates after PTO, non-billable days, overhead, and taxes.',
            'category' => 'productivity-utilities',
            'tool_type' => 'calculator',
            'icon' => 'laptop',
            'is_featured' => true,
            'methodology' => "Billable Days = 260 Weekdays - Vacation Days - Public Holidays - Sick/Unbilled Days.\nGross Revenue Needed = (Target Take-Home / (1 - Tax Rate%)) + Annual Overhead.",
            'example_input' => ['currency' => 'USD', 'target_net_annual' => 110000, 'tax_rate_pct' => 25, 'annual_expenses' => 6000, 'pto_days' => 25, 'utilization_pct' => 85],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'currency', 'label' => 'Currency', 'type' => 'select', 'options' => ['USD' => 'USD ($)', 'EUR' => 'EUR (€)', 'GBP' => 'GBP (£)', 'INR' => 'INR (₹)'], 'default' => 'USD', 'col' => 4],
            ['name' => 'target_net_annual', 'label' => 'Target Net Annual Take-Home', 'type' => 'number', 'default' => 100000, 'min' => 1, 'col' => 4, 'required' => true],
            ['name' => 'tax_rate_pct', 'label' => 'Effective Tax Rate (%)', 'type' => 'number', 'default' => 25, 'min' => 0, 'max' => 70, 'col' => 4],
            ['name' => 'annual_expenses', 'label' => 'Annual Business Overhead', 'type' => 'number', 'default' => 5000, 'min' => 0, 'col' => 4],
            ['name' => 'pto_days', 'label' => 'Vacation + Holiday Days / Year', 'type' => 'number', 'default' => 25, 'min' => 0, 'max' => 200, 'col' => 4],
            ['name' => 'utilization_pct', 'label' => 'Billable Utilization (%)', 'type' => 'number', 'default' => 85, 'min' => 10, 'max' => 100, 'col' => 4],
        ];
    }

    protected function rules(): array
    {
        return [
            'currency' => ['required', 'in:USD,EUR,GBP,INR'],
            'target_net_annual' => ['required', 'numeric', 'min:1'],
            'tax_rate_pct' => ['required', 'numeric', 'min:0', 'max:75'],
            'annual_expenses' => ['nullable', 'numeric', 'min:0'],
            'pto_days' => ['required', 'integer', 'min:0', 'max:250'],
            'utilization_pct' => ['required', 'numeric', 'min:10', 'max:100'],
        ];
    }

    public function execute(array $input): array
    {
        $workDays = max(1, (260 - (int) $input['pto_days']) * ((float) $input['utilization_pct'] / 100));
        $taxFactor = max(0.1, 1 - ((float) $input['tax_rate_pct'] / 100));
        $grossNeeded = ((float) $input['target_net_annual'] / $taxFactor) + (float) ($input['annual_expenses'] ?? 0);

        $dayRate = $grossNeeded / $workDays;
        $hourlyRate = $dayRate / 8;

        return [
            'currency' => $input['currency'],
            'billable_days' => round($workDays, 0),
            'gross_annual_revenue' => round($grossNeeded, 2),
            'required_day_rate' => round($dayRate, 2),
            'required_hourly_rate' => round($hourlyRate, 2),
            'monthly_retainer_equiv' => round($grossNeeded / 12, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        $c = $result['currency'];

        return [
            'summary' => [
                ['label' => 'Required Day Rate (8h)', 'value' => DecimalMath::formatCurrency($result['required_day_rate'], $c).'/day', 'accent' => 'primary'],
                ['label' => 'Required Hourly Rate', 'value' => DecimalMath::formatCurrency($result['required_hourly_rate'], $c).'/hr', 'accent' => 'success'],
                ['label' => 'Gross Revenue Needed', 'value' => DecimalMath::formatCurrency($result['gross_annual_revenue'], $c).'/yr', 'accent' => 'body'],
                ['label' => 'Billable Days / Year', 'value' => (string) $result['billable_days'].' days', 'accent' => 'body'],
            ],
        ];
    }
}
