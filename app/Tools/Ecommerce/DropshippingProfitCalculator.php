<?php

namespace App\Tools\Ecommerce;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class DropshippingProfitCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'dropshipping-profit-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Dropshipping Profit Calculator',
            'short_description' => 'Calculate per-order and monthly net profit for dropshipping stores including supplier cost, shipping, ad CPA, fees, and refunds.',
            'category' => 'business-tools',
            'tool_type' => 'ecommerce',
            'icon' => 'truck',
            'methodology' => 'Net Profit = Selling Price - Supplier Cost - Supplier Shipping - Payment Gateway Fee - Ad CPA - Refund Reserve.',
            'example_input' => ['selling_price' => 49.95, 'supplier_cost' => 14.50, 'supplier_shipping' => 4.50, 'cpa' => 14.00, 'gateway_pct' => 2.9, 'refund_reserve_pct' => 4, 'monthly_orders' => 300],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'selling_price', 'label' => 'Retail Price ($)', 'type' => 'number', 'default' => 45, 'min' => 0, 'step' => '0.01', 'col' => 4, 'required' => true],
            ['name' => 'supplier_cost', 'label' => 'Supplier Unit Cost ($)', 'type' => 'number', 'default' => 12, 'min' => 0, 'step' => '0.01', 'col' => 4, 'required' => true],
            ['name' => 'supplier_shipping', 'label' => 'Supplier Shipping ($)', 'type' => 'number', 'default' => 4, 'min' => 0, 'step' => '0.01', 'col' => 4],
            ['name' => 'cpa', 'label' => 'Ad Spend / Order ($)', 'type' => 'number', 'default' => 12, 'min' => 0, 'step' => '0.01', 'col' => 3],
            ['name' => 'gateway_pct', 'label' => 'Payment Fee (%)', 'type' => 'number', 'default' => 2.9, 'min' => 0, 'max' => 20, 'step' => '0.1', 'col' => 3],
            ['name' => 'refund_reserve_pct', 'label' => 'Refund Reserve (%)', 'type' => 'number', 'default' => 3, 'min' => 0, 'max' => 50, 'step' => '0.5', 'col' => 3],
            ['name' => 'monthly_orders', 'label' => 'Monthly Orders', 'type' => 'number', 'default' => 200, 'min' => 0, 'col' => 3],
        ];
    }

    protected function rules(): array
    {
        return [
            'selling_price' => ['required', 'numeric', 'min:0'],
            'supplier_cost' => ['required', 'numeric', 'min:0'],
            'supplier_shipping' => ['nullable', 'numeric', 'min:0'],
            'cpa' => ['nullable', 'numeric', 'min:0'],
            'gateway_pct' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'refund_reserve_pct' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'monthly_orders' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $price = (float) $input['selling_price'];
        $fee = ($price * ((float) ($input['gateway_pct'] ?? 2.9) / 100)) + 0.30;
        $refund = $price * ((float) ($input['refund_reserve_pct'] ?? 0) / 100);
        $totalCost = (float) $input['supplier_cost'] + (float) ($input['supplier_shipping'] ?? 0) + (float) ($input['cpa'] ?? 0) + $fee + $refund;
        $profitUnit = $price - $totalCost;
        $orders = (int) ($input['monthly_orders'] ?? 0);

        return [
            'profit_per_order' => round($profitUnit, 2),
            'margin_pct' => $price > 0 ? round(($profitUnit / $price) * 100, 1) : 0.0,
            'monthly_revenue' => round($price * $orders, 2),
            'monthly_net_profit' => round($profitUnit * $orders, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Net Profit / Order', 'value' => DecimalMath::formatCurrency($result['profit_per_order'], 'USD'), 'accent' => $result['profit_per_order'] >= 0 ? 'success' : 'danger'],
                ['label' => 'Net Margin', 'value' => $result['margin_pct'].'%', 'accent' => 'primary'],
                ['label' => 'Monthly Revenue', 'value' => DecimalMath::formatCurrency($result['monthly_revenue'], 'USD'), 'accent' => 'body'],
                ['label' => 'Monthly Net Profit', 'value' => DecimalMath::formatCurrency($result['monthly_net_profit'], 'USD'), 'accent' => $result['monthly_net_profit'] >= 0 ? 'success' : 'danger'],
            ],
        ];
    }
}
