<?php

namespace App\Tools\Ecommerce;

use App\Tools\AbstractTool;

class DimensionalWeightCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'dimensional-weight-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Shipping Dimensional Weight Calculator',
            'short_description' => 'Calculate carrier dimensional (volumetric) weight vs actual weight for DHL, FedEx, UPS, and domestic air freight.',
            'category' => 'business-tools',
            'tool_type' => 'ecommerce',
            'icon' => 'box',
            'methodology' => 'Volumetric Weight = ceil((L × W × H) / Carrier Divisor). Billable weight is the greater of actual weight and dimensional weight.',
            'example_input' => ['unit_system' => 'metric', 'length' => 40, 'width' => 30, 'height' => 25, 'actual_weight' => 4.2, 'divisor' => 5000],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'unit_system', 'label' => 'Unit System', 'type' => 'select', 'options' => ['metric' => 'Metric (cm / kg)', 'imperial' => 'Imperial (in / lb)'], 'default' => 'metric', 'col' => 4],
            ['name' => 'divisor', 'label' => 'Carrier DIM Divisor', 'type' => 'select', 'options' => ['5000' => '5000 (cm/kg — DHL/FedEx/UPS Intl)', '6000' => '6000 (cm/kg — Economy Air)', '139' => '139 (in/lb — FedEx/UPS US)', '166' => '166 (in/lb — USPS)'], 'default' => '5000', 'col' => 4],
            ['name' => 'actual_weight', 'label' => 'Actual Weight (kg or lb)', 'type' => 'number', 'default' => 3.5, 'min' => 0.01, 'step' => '0.1', 'col' => 4, 'required' => true],
            ['name' => 'length', 'label' => 'Length', 'type' => 'number', 'default' => 40, 'min' => 0.1, 'step' => '0.1', 'col' => 4, 'required' => true],
            ['name' => 'width', 'label' => 'Width', 'type' => 'number', 'default' => 30, 'min' => 0.1, 'step' => '0.1', 'col' => 4, 'required' => true],
            ['name' => 'height', 'label' => 'Height', 'type' => 'number', 'default' => 20, 'min' => 0.1, 'step' => '0.1', 'col' => 4, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'unit_system' => ['required', 'in:metric,imperial'],
            'divisor' => ['required', 'numeric', 'min:1'],
            'actual_weight' => ['required', 'numeric', 'min:0.01'],
            'length' => ['required', 'numeric', 'min:0.1'],
            'width' => ['required', 'numeric', 'min:0.1'],
            'height' => ['required', 'numeric', 'min:0.1'],
        ];
    }

    public function execute(array $input): array
    {
        $volume = (float) $input['length'] * (float) $input['width'] * (float) $input['height'];
        $dimWeightRaw = $volume / (float) $input['divisor'];
        $dimWeight = (float) ceil($dimWeightRaw);
        $actual = (float) $input['actual_weight'];
        $billable = max($actual, $dimWeight);
        $unit = $input['unit_system'] === 'imperial' ? 'lb' : 'kg';

        return [
            'unit' => $unit,
            'dim_weight_exact' => round($dimWeightRaw, 2),
            'dim_weight_rounded' => $dimWeight,
            'actual_weight' => $actual,
            'billable_weight' => $billable,
            'billed_by' => $dimWeight > $actual ? 'Dimensional Weight' : 'Actual Weight',
        ];
    }

    public function formatOutput(array $result): array
    {
        $u = $result['unit'];

        return [
            'summary' => [
                ['label' => 'Billable Weight', 'value' => $result['billable_weight']." {$u}", 'accent' => 'primary'],
                ['label' => 'Dimensional Weight', 'value' => $result['dim_weight_rounded']." {$u} ({$result['dim_weight_exact']} exact)", 'accent' => 'warning'],
                ['label' => 'Actual Weight', 'value' => $result['actual_weight']." {$u}", 'accent' => 'body'],
                ['label' => 'Carrier Billing Basis', 'value' => $result['billed_by'], 'accent' => 'success'],
            ],
        ];
    }
}
