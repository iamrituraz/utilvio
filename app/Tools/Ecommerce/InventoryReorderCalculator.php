<?php

namespace App\Tools\Ecommerce;

use App\Tools\AbstractTool;

class InventoryReorderCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'inventory-reorder-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Inventory Reorder Point & EOQ Calculator',
            'short_description' => 'Calculate safety stock, Reorder Point (ROP), and Economic Order Quantity (EOQ) to prevent stockouts and overstocking.',
            'category' => 'business-tools',
            'tool_type' => 'ecommerce',
            'icon' => 'boxes',
            'methodology' => "Safety Stock = Daily Sales × Safety Days.\nReorder Point (ROP) = (Daily Sales × Supplier Lead Time) + Safety Stock.\nEOQ = sqrt((2 × Annual Demand × Order Cost) / Annual Holding Cost per Unit).",
            'example_input' => ['daily_sales_units' => 18, 'lead_time_days' => 21, 'safety_days' => 7, 'ordering_cost' => 120, 'holding_cost_per_unit_yr' => 2.50],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'daily_sales_units', 'label' => 'Avg Daily Sales (Units)', 'type' => 'number', 'default' => 15, 'min' => 0.1, 'step' => '0.1', 'col' => 4, 'required' => true],
            ['name' => 'lead_time_days', 'label' => 'Supplier Lead Time (Days)', 'type' => 'number', 'default' => 14, 'min' => 1, 'col' => 4, 'required' => true],
            ['name' => 'safety_days', 'label' => 'Safety Buffer (Days)', 'type' => 'number', 'default' => 7, 'min' => 0, 'col' => 4],
            ['name' => 'ordering_cost', 'label' => 'Fixed Cost per PO ($)', 'type' => 'number', 'default' => 100, 'min' => 0, 'col' => 6],
            ['name' => 'holding_cost_per_unit_yr', 'label' => 'Holding Cost / Unit / Year ($)', 'type' => 'number', 'default' => 2, 'min' => 0.01, 'step' => '0.01', 'col' => 6],
        ];
    }

    protected function rules(): array
    {
        return [
            'daily_sales_units' => ['required', 'numeric', 'min:0.1'],
            'lead_time_days' => ['required', 'integer', 'min:1'],
            'safety_days' => ['nullable', 'integer', 'min:0'],
            'ordering_cost' => ['nullable', 'numeric', 'min:0'],
            'holding_cost_per_unit_yr' => ['nullable', 'numeric', 'min:0.01'],
        ];
    }

    public function execute(array $input): array
    {
        $daily = (float) $input['daily_sales_units'];
        $lead = (int) $input['lead_time_days'];
        $safetyDays = (int) ($input['safety_days'] ?? 0);

        $safetyStock = (int) ceil($daily * $safetyDays);
        $rop = (int) ceil(($daily * $lead) + $safetyStock);
        $annualDemand = $daily * 365;
        $orderCost = (float) ($input['ordering_cost'] ?? 0);
        $holding = (float) ($input['holding_cost_per_unit_yr'] ?? 1);
        $eoq = $orderCost > 0 ? (int) ceil(sqrt((2 * $annualDemand * $orderCost) / $holding)) : (int) ceil($daily * 30);

        return [
            'safety_stock' => $safetyStock,
            'reorder_point' => $rop,
            'eoq' => $eoq,
            'annual_demand' => (int) round($annualDemand),
            'orders_per_year' => $eoq > 0 ? round($annualDemand / $eoq, 1) : 0,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Reorder Point (ROP)', 'value' => number_format($result['reorder_point']).' units', 'accent' => 'primary'],
                ['label' => 'Safety Stock', 'value' => number_format($result['safety_stock']).' units', 'accent' => 'body'],
                ['label' => 'Economic Order Qty (EOQ)', 'value' => number_format($result['eoq']).' units', 'accent' => 'success'],
                ['label' => 'Est. Orders / Year', 'value' => (string) $result['orders_per_year'], 'accent' => 'body'],
            ],
        ];
    }
}
