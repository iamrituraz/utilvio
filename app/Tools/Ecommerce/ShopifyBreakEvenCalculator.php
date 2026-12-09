<?php

namespace App\Tools\Ecommerce;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class ShopifyBreakEvenCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'shopify-break-even-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Shopify Break-Even Calculator',
            'short_description' => 'Find monthly orders and revenue needed to break even after Shopify plan fees, apps, payment fees, COGS, and CPA.',
            'category' => 'business-tools',
            'tool_type' => 'ecommerce',
            'icon' => 'store',
            'methodology' => 'Break-Even Orders = Fixed Monthly Store Cost / Contribution Margin per Order, where Contribution = AOV - COGS - Shipping - Payment Fee - Ad CPA.',
            'example_input' => ['fixed_monthly_cost' => 189, 'aov' => 68, 'cogs_per_order' => 24, 'shipping_per_order' => 7, 'payment_fee_pct' => 2.9, 'payment_fee_fixed' => 0.30, 'cpa' => 16],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'fixed_monthly_cost', 'label' => 'Shopify Plan + Apps ($ / mo)', 'type' => 'number', 'default' => 129, 'min' => 0, 'col' => 4, 'required' => true],
            ['name' => 'aov', 'label' => 'Average Order Value ($)', 'type' => 'number', 'default' => 65, 'min' => 0.01, 'step' => '0.01', 'col' => 4, 'required' => true],
            ['name' => 'cogs_per_order', 'label' => 'COGS / Order ($)', 'type' => 'number', 'default' => 22, 'min' => 0, 'step' => '0.01', 'col' => 4, 'required' => true],
            ['name' => 'shipping_per_order', 'label' => 'Net Shipping Cost ($)', 'type' => 'number', 'default' => 6, 'min' => 0, 'step' => '0.01', 'col' => 3],
            ['name' => 'payment_fee_pct', 'label' => 'Gateway Fee (%)', 'type' => 'number', 'default' => 2.9, 'min' => 0, 'max' => 20, 'step' => '0.1', 'col' => 3],
            ['name' => 'payment_fee_fixed', 'label' => 'Fixed Fee ($)', 'type' => 'number', 'default' => 0.30, 'min' => 0, 'step' => '0.01', 'col' => 3],
            ['name' => 'cpa', 'label' => 'Ad Cost / Order (CPA $)', 'type' => 'number', 'default' => 15, 'min' => 0, 'step' => '0.01', 'col' => 3],
        ];
    }

    protected function rules(): array
    {
        return [
            'fixed_monthly_cost' => ['required', 'numeric', 'min:0'],
            'aov' => ['required', 'numeric', 'min:0.01'],
            'cogs_per_order' => ['required', 'numeric', 'min:0'],
            'shipping_per_order' => ['nullable', 'numeric', 'min:0'],
            'payment_fee_pct' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'payment_fee_fixed' => ['nullable', 'numeric', 'min:0'],
            'cpa' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $aov = (float) $input['aov'];
        $gateway = ($aov * ((float) ($input['payment_fee_pct'] ?? 2.9) / 100)) + (float) ($input['payment_fee_fixed'] ?? 0.30);
        $variable = (float) $input['cogs_per_order'] + (float) ($input['shipping_per_order'] ?? 0) + $gateway + (float) ($input['cpa'] ?? 0);
        $contribution = $aov - $variable;
        $fixed = (float) $input['fixed_monthly_cost'];

        $breakEvenOrders = $contribution > 0 ? (int) ceil($fixed / $contribution) : null;
        $breakEvenRevenue = $breakEvenOrders !== null ? $breakEvenOrders * $aov : null;
        $maxCpa = $aov - ((float) $input['cogs_per_order'] + (float) ($input['shipping_per_order'] ?? 0) + $gateway);
        $breakEvenRoas = $maxCpa > 0 ? round($aov / $maxCpa, 2) : null;

        return [
            'contribution_margin' => round($contribution, 2),
            'break_even_orders' => $breakEvenOrders,
            'break_even_revenue' => $breakEvenRevenue !== null ? round($breakEvenRevenue, 2) : null,
            'max_cpa' => round($maxCpa, 2),
            'break_even_roas' => $breakEvenRoas,
        ];
    }

    public function formatOutput(array $result): array
    {
        $warnings = $result['contribution_margin'] <= 0 ? ['Contribution margin per order is <= $0. Reduce CPA/COGS or raise AOV to reach break-even.'] : [];

        return [
            'summary' => [
                ['label' => 'Contribution / Order', 'value' => DecimalMath::formatCurrency($result['contribution_margin'], 'USD'), 'accent' => $result['contribution_margin'] > 0 ? 'success' : 'danger'],
                ['label' => 'Break-Even Orders / Mo', 'value' => $result['break_even_orders'] !== null ? number_format($result['break_even_orders']) : 'Unreachable', 'accent' => 'primary'],
                ['label' => 'Break-Even Revenue', 'value' => $result['break_even_revenue'] !== null ? DecimalMath::formatCurrency($result['break_even_revenue'], 'USD') : 'N/A', 'accent' => 'body'],
                ['label' => 'Break-Even ROAS', 'value' => $result['break_even_roas'] !== null ? $result['break_even_roas'].'x' : 'N/A', 'accent' => 'warning'],
            ],
            'warnings' => $warnings,
        ];
    }
}
