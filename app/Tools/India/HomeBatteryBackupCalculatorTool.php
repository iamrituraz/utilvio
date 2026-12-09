<?php

namespace App\Tools\India;

use App\Tools\AbstractTool;

class HomeBatteryBackupCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'home-battery-backup-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Home Inverter & Battery Backup Calculator',
            'short_description' => 'Size inverter VA rating, battery Ah capacity, and backup runtime hours for fans, lights, routers, laptops, and appliances.',
            'category' => 'india-calculators',
            'tool_type' => 'india',
            'icon' => 'battery',
            'methodology' => 'Required Energy (Wh) = Load Watts × Backup Hours / (Inverter Efficiency × Depth of Discharge). Battery Ah = Required Wh / System Voltage.',
            'example_input' => ['total_load_watts' => 450, 'backup_hours' => 5, 'battery_voltage' => 12, 'battery_type' => 'lithium'],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'total_load_watts', 'label' => 'Connected Appliance Load (Watts)', 'type' => 'number', 'default' => 400, 'min' => 10, 'col' => 3, 'required' => true],
            ['name' => 'backup_hours', 'label' => 'Desired Backup Hours', 'type' => 'number', 'default' => 4, 'min' => 0.5, 'step' => '0.5', 'col' => 3, 'required' => true],
            ['name' => 'battery_voltage', 'label' => 'System Voltage (V)', 'type' => 'select', 'options' => ['12' => '12V (Single Battery)', '24' => '24V (Dual Battery)', '48' => '48V (Home Hybrid)'], 'default' => '12', 'col' => 3],
            ['name' => 'battery_type', 'label' => 'Battery Chemistry', 'type' => 'select', 'options' => ['lead_acid' => 'Tubular Lead-Acid (70% DoD)', 'lithium' => 'LiFePO4 Lithium (90% DoD)'], 'default' => 'lead_acid', 'col' => 3],
        ];
    }

    protected function rules(): array
    {
        return [
            'total_load_watts' => ['required', 'numeric', 'min:10'],
            'backup_hours' => ['required', 'numeric', 'min:0.5'],
            'battery_voltage' => ['required', 'in:12,24,48'],
            'battery_type' => ['required', 'in:lead_acid,lithium'],
        ];
    }

    public function execute(array $input): array
    {
        $watts = (float) $input['total_load_watts'];
        $hours = (float) $input['backup_hours'];
        $dod = $input['battery_type'] === 'lithium' ? 0.90 : 0.70;
        $invEff = 0.85;

        $requiredWh = ($watts * $hours) / ($dod * $invEff);
        $requiredAh = (int) ceil($requiredWh / (int) $input['battery_voltage']);
        $recommendedVa = (int) ceil(($watts / 0.8) / 100) * 100;

        return [
            'required_kwh' => round($requiredWh / 1000, 2),
            'required_ah' => $recommendedAh = $requiredAh,
            'recommended_inverter_va' => max(600, $recommendedVa),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Required Battery Capacity', 'value' => $result['required_ah'].' Ah ('.$result['required_kwh'].' kWh)', 'accent' => 'primary'],
                ['label' => 'Recommended Inverter Rating', 'value' => number_format($result['recommended_inverter_va']).' VA', 'accent' => 'success'],
            ],
        ];
    }
}
