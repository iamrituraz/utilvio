<?php

namespace App\Tools\Ecommerce;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class BusinessBreakEvenCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'business-break-even-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Business Break-Even Calculator',
            'short_description' => 'Determine break-even sales units, break-even revenue, contribution margin ratio, and profit at target volume.',
            'category' => 'business-tools',
            'tool_type' => 'calculator',
            'icon' => 'scale',
            'methodology' => "Contribution Margin = Unit Price - Variable Cost.\nBreak-Even Units = ceil(Fixed Costs / Contribution Margin).",
            'example_input' => ['fixed_costs' => 12000, 'unit_price' => 80, 'variable_cost_per_unit' => 32, 'expected_units' => 400],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'fixed_costs', 'label' => 'Monthly Fixed Costs ($)', 'type' => 'number', 'default' => 8000, 'min' => 0, 'col' => 3, 'required' => true],
            ['name' => 'unit_price', 'label' => 'Unit Selling Price ($)', 'type' => 'number', 'default' => 75, 'min' => 0.01, 'step' => '0.01', 'col' => 3, 'required' => true],
            ['name' => 'variable_cost_per_unit', 'label' => 'Variable Cost / Unit ($)', 'type' => 'number', 'default' => 30, 'min' => 0, 'step' => '0.01', 'col' => 3, 'required' => true],
            ['name' => 'expected_units', 'label' => 'Target Monthly Units', 'type' => 'number', 'default' => 300, 'min' => 0, 'col' => 3],
        ];
    }

    protected function rules(): array
    {
        return [
            'fixed_costs' => ['required', 'numeric', 'min:0'],
            'unit_price' => ['required', 'numeric', 'min:0.01'],
            'variable_cost_per_unit' => ['required', 'numeric', 'min:0'],
            'expected_units' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $fixed = (float) $input['fixed_costs'];
        $price = (float) $input['unit_price'];
        $var = (float) $input['variable_cost_per_unit'];
        $cm = $price - $var;

        $beUnits = $cm > 0 ? (int) ceil($fixed / $cm) : null;
        $beRevenue = $beUnits !== null ? round($beUnits * $price, 2) : null;
        $targetUnits = (int) ($input['expected_units'] ?? 0);
        $targetProfit = ($targetUnits * $cm) - $fixed;

        return [
            'contribution_margin' => round($cm, 2),
            'cm_ratio_pct' => $price > 0 ? round(($cm / $price) * 100, 1) : 0.0,
            'break_even_units' => $beUnits,
            'break_even_revenue' => $beRevenue,
            'target_profit' => round($targetProfit, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Break-Even Units', 'value' => $result['break_even_units'] !== null ? number_format($result['break_even_units']) : 'Unreachable', 'accent' => 'primary'],
                ['label' => 'Break-Even Revenue', 'value' => $result['break_even_revenue'] !== null ? DecimalMath::formatCurrency($result['break_even_revenue'], 'USD') : 'N/A', 'accent' => 'body'],
                ['label' => 'Contribution / Unit', 'value' => DecimalMath::formatCurrency($result['contribution_margin'], 'USD')." ({$result['cm_ratio_pct']}%)", 'accent' => 'success'],
                ['label' => 'Profit at Target Volume', 'value' => DecimalMath::formatCurrency($result['target_profit'], 'USD'), 'accent' => $result['target_profit'] >= 0 ? 'success' : 'danger'],
            ],
        ];
    }
}
