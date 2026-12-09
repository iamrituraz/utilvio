<?php

namespace App\Tools\India;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class ElectricityBillCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'electricity-bill-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Electricity Bill Slab Calculator',
            'short_description' => 'Estimate monthly domestic electricity bills across progressive kWh tariff slabs, fixed meter charges, and electricity duty.',
            'category' => 'india-calculators',
            'tool_type' => 'india',
            'icon' => 'zap',
            'methodology' => 'Applies progressive residential kWh blocks (0–100, 101–300, 301–500, >500 units) plus fixed sanction-load charge and electricity duty %.',
            'example_input' => ['units_kwh' => 420, 'fixed_charge' => 150, 'duty_pct' => 5],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'units_kwh', 'label' => 'Monthly Consumption (kWh Units)', 'type' => 'number', 'default' => 350, 'min' => 0, 'col' => 4, 'required' => true],
            ['name' => 'fixed_charge', 'label' => 'Monthly Fixed Meter Charge (₹)', 'type' => 'number', 'default' => 120, 'min' => 0, 'col' => 4],
            ['name' => 'duty_pct', 'label' => 'Electricity Duty / Tax (%)', 'type' => 'number', 'default' => 5, 'min' => 0, 'max' => 30, 'step' => '0.5', 'col' => 4],
        ];
    }

    protected function rules(): array
    {
        return [
            'units_kwh' => ['required', 'numeric', 'min:0'],
            'fixed_charge' => ['nullable', 'numeric', 'min:0'],
            'duty_pct' => ['nullable', 'numeric', 'min:0', 'max:35'],
        ];
    }

    public function execute(array $input): array
    {
        $u = (float) $input['units_kwh'];
        $slabs = [[100, 4.0], [300, 6.5], [500, 8.0], [INF, 9.5]];
        $energyCharge = 0.0;
        $prev = 0.0;
        $breakdown = [];

        foreach ($slabs as [$limit, $rate]) {
            if ($u <= $prev) {
                break;
            }
            $slice = min($u, $limit) - $prev;
            $cost = $slice * $rate;
            $energyCharge += $cost;
            $breakdown[] = [($prev + 1).'–'.($limit === INF ? '+' : $limit).' kWh', round($slice, 1), '₹'.$rate, DecimalMath::formatCurrency($cost, 'INR')];
            $prev = $limit;
        }

        $fixed = (float) ($input['fixed_charge'] ?? 0);
        $duty = ($energyCharge + $fixed) * ((float) ($input['duty_pct'] ?? 0) / 100);
        $total = $energyCharge + $fixed + $duty;

        return [
            'energy_charge' => round($energyCharge, 2),
            'fixed_charge' => round($fixed, 2),
            'duty' => round($duty, 2),
            'total_bill' => round($total, 2),
            'effective_rate' => $u > 0 ? round($total / $u, 2) : 0.0,
            'breakdown' => $breakdown,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Total Estimated Bill', 'value' => DecimalMath::formatCurrency($result['total_bill'], 'INR'), 'accent' => 'primary'],
                ['label' => 'Energy Charges', 'value' => DecimalMath::formatCurrency($result['energy_charge'], 'INR'), 'accent' => 'body'],
                ['label' => 'Effective Rate / Unit', 'value' => '₹'.$result['effective_rate'].'/kWh', 'accent' => 'warning'],
            ],
            'table' => [
                'title' => 'Reference Progressive Slab Breakdown',
                'headers' => ['Slab', 'Units', 'Rate', 'Amount'],
                'rows' => $result['breakdown'],
            ],
        ];
    }
}
