<?php

namespace App\Tools\Ecommerce;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class LandedCostCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'landed-cost-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'International Landed Cost Calculator',
            'short_description' => 'Compute total shipment and per-unit landed cost across FOB value, freight, insurance, customs duty, import VAT/GST, and brokerage.',
            'category' => 'business-tools',
            'tool_type' => 'ecommerce',
            'icon' => 'globe',
            'methodology' => "CIF Value = FOB Value + International Freight + Insurance.\nCustoms Duty = CIF × Duty %.\nImport Tax = (CIF + Duty) × Import VAT/GST %.\nTotal Landed Cost = CIF + Duty + Import Tax + Customs Brokerage.",
            'example_input' => ['units' => 500, 'fob_total' => 4500, 'freight' => 650, 'insurance' => 90, 'duty_pct' => 6.5, 'import_tax_pct' => 18, 'brokerage' => 175],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'units', 'label' => 'Shipment Units', 'type' => 'number', 'default' => 500, 'min' => 1, 'col' => 4, 'required' => true],
            ['name' => 'fob_total', 'label' => 'Total FOB Goods Value ($)', 'type' => 'number', 'default' => 4000, 'min' => 0, 'step' => '0.01', 'col' => 4, 'required' => true],
            ['name' => 'freight', 'label' => 'Intl Freight ($)', 'type' => 'number', 'default' => 600, 'min' => 0, 'step' => '0.01', 'col' => 4],
            ['name' => 'insurance', 'label' => 'Cargo Insurance ($)', 'type' => 'number', 'default' => 75, 'min' => 0, 'step' => '0.01', 'col' => 3],
            ['name' => 'duty_pct', 'label' => 'Customs Duty (%)', 'type' => 'number', 'default' => 5, 'min' => 0, 'max' => 100, 'step' => '0.1', 'col' => 3],
            ['name' => 'import_tax_pct', 'label' => 'Import VAT / GST (%)', 'type' => 'number', 'default' => 10, 'min' => 0, 'max' => 100, 'step' => '0.1', 'col' => 3],
            ['name' => 'brokerage', 'label' => 'Brokerage & Port Fees ($)', 'type' => 'number', 'default' => 150, 'min' => 0, 'step' => '0.01', 'col' => 3],
        ];
    }

    protected function rules(): array
    {
        return [
            'units' => ['required', 'integer', 'min:1'],
            'fob_total' => ['required', 'numeric', 'min:0'],
            'freight' => ['nullable', 'numeric', 'min:0'],
            'insurance' => ['nullable', 'numeric', 'min:0'],
            'duty_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'import_tax_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'brokerage' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $cif = (float) $input['fob_total'] + (float) ($input['freight'] ?? 0) + (float) ($input['insurance'] ?? 0);
        $duty = $cif * ((float) ($input['duty_pct'] ?? 0) / 100);
        $importTax = ($cif + $duty) * ((float) ($input['import_tax_pct'] ?? 0) / 100);
        $brokerage = (float) ($input['brokerage'] ?? 0);
        $totalLanded = $cif + $duty + $importTax + $brokerage;
        $perUnit = $totalLanded / (int) $input['units'];

        return [
            'cif_value' => round($cif, 2),
            'customs_duty' => round($duty, 2),
            'import_tax' => round($importTax, 2),
            'total_landed_cost' => round($totalLanded, 2),
            'landed_cost_per_unit' => round($perUnit, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Landed Cost / Unit', 'value' => DecimalMath::formatCurrency($result['landed_cost_per_unit'], 'USD'), 'accent' => 'primary'],
                ['label' => 'Total Landed Cost', 'value' => DecimalMath::formatCurrency($result['total_landed_cost'], 'USD'), 'accent' => 'success'],
                ['label' => 'CIF Value', 'value' => DecimalMath::formatCurrency($result['cif_value'], 'USD'), 'accent' => 'body'],
                ['label' => 'Duty + Import Tax', 'value' => DecimalMath::formatCurrency($result['customs_duty'] + $result['import_tax'], 'USD'), 'accent' => 'warning'],
            ],
        ];
    }
}
