<?php

namespace App\Tools\Ecommerce;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class ReturnRefundLossCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'return-refund-loss-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Return & Refund Loss Calculator',
            'short_description' => 'Quantify hidden margin erosion from product returns, outbound/reverse shipping, unsellable inventory write-offs, and processing fees.',
            'category' => 'business-tools',
            'tool_type' => 'ecommerce',
            'icon' => 'rotate-ccw',
            'methodology' => 'Loss per Return = Refunded Revenue Margin + Outbound Shipping Loss + Return Label Cost + Unsellable COGS Write-Off + Non-Refundable Gateway Fee.',
            'example_input' => ['monthly_orders' => 1500, 'aov' => 55, 'cogs' => 18, 'return_rate_pct' => 12, 'outbound_shipping' => 6, 'return_shipping' => 6.50, 'unsellable_pct' => 25, 'gateway_fee_pct' => 2.9],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'monthly_orders', 'label' => 'Monthly Gross Orders', 'type' => 'number', 'default' => 1000, 'min' => 1, 'col' => 4, 'required' => true],
            ['name' => 'aov', 'label' => 'Average Order Value ($)', 'type' => 'number', 'default' => 50, 'min' => 0, 'step' => '0.01', 'col' => 4, 'required' => true],
            ['name' => 'cogs', 'label' => 'COGS / Unit ($)', 'type' => 'number', 'default' => 16, 'min' => 0, 'step' => '0.01', 'col' => 4, 'required' => true],
            ['name' => 'return_rate_pct', 'label' => 'Return Rate (%)', 'type' => 'number', 'default' => 10, 'min' => 0, 'max' => 100, 'step' => '0.5', 'col' => 3, 'required' => true],
            ['name' => 'outbound_shipping', 'label' => 'Lost Outbound Ship ($)', 'type' => 'number', 'default' => 6, 'min' => 0, 'step' => '0.01', 'col' => 3],
            ['name' => 'return_shipping', 'label' => 'Return Label Cost ($)', 'type' => 'number', 'default' => 6, 'min' => 0, 'step' => '0.01', 'col' => 3],
            ['name' => 'unsellable_pct', 'label' => 'Damaged / Unsellable (%)', 'type' => 'number', 'default' => 20, 'min' => 0, 'max' => 100, 'step' => 1, 'col' => 3],
            ['name' => 'gateway_fee_pct', 'label' => 'Non-Refunded Fee (%)', 'type' => 'number', 'default' => 2.9, 'min' => 0, 'max' => 15, 'step' => '0.1', 'col' => 12],
        ];
    }

    protected function rules(): array
    {
        return [
            'monthly_orders' => ['required', 'integer', 'min:1'],
            'aov' => ['required', 'numeric', 'min:0'],
            'cogs' => ['required', 'numeric', 'min:0'],
            'return_rate_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'outbound_shipping' => ['nullable', 'numeric', 'min:0'],
            'return_shipping' => ['nullable', 'numeric', 'min:0'],
            'unsellable_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'gateway_fee_pct' => ['nullable', 'numeric', 'min:0', 'max:15'],
        ];
    }

    public function execute(array $input): array
    {
        $orders = (int) $input['monthly_orders'];
        $returnedOrders = $orders * ((float) $input['return_rate_pct'] / 100);
        $aov = (float) $input['aov'];
        $cogs = (float) $input['cogs'];

        $refundedGross = $returnedOrders * $aov;
        $shippingLoss = $returnedOrders * ((float) ($input['outbound_shipping'] ?? 0) + (float) ($input['return_shipping'] ?? 0));
        $writeOffLoss = $returnedOrders * $cogs * ((float) ($input['unsellable_pct'] ?? 0) / 100);
        $gatewayLoss = $returnedOrders * ($aov * ((float) ($input['gateway_fee_pct'] ?? 0) / 100));
        $directOpsLoss = $shippingLoss + $writeOffLoss + $gatewayLoss;

        return [
            'returned_orders' => round($returnedOrders, 1),
            'refunded_revenue' => round($refundedGross, 2),
            'shipping_loss' => round($shippingLoss, 2),
            'inventory_writeoff' => round($writeOffLoss, 2),
            'gateway_loss' => round($gatewayLoss, 2),
            'direct_ops_loss' => round($directOpsLoss, 2),
            'annual_ops_loss' => round($directOpsLoss * 12, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Returned Orders / Mo', 'value' => (string) $result['returned_orders'], 'accent' => 'body'],
                ['label' => 'Refunded Revenue / Mo', 'value' => DecimalMath::formatCurrency($result['refunded_revenue'], 'USD'), 'accent' => 'warning'],
                ['label' => 'Direct Operational Loss / Mo', 'value' => DecimalMath::formatCurrency($result['direct_ops_loss'], 'USD'), 'accent' => 'danger'],
                ['label' => 'Annualized Return Loss', 'value' => DecimalMath::formatCurrency($result['annual_ops_loss'], 'USD'), 'accent' => 'danger'],
            ],
            'table' => [
                'title' => 'Monthly Return Cost Drivers',
                'headers' => ['Loss Category', 'Monthly Amount'],
                'rows' => [
                    ['Two-Way Shipping Loss', DecimalMath::formatCurrency($result['shipping_loss'], 'USD')],
                    ['Damaged / Unsellable Inventory Write-Off', DecimalMath::formatCurrency($result['inventory_writeoff'], 'USD')],
                    ['Non-Refundable Processing Fees', DecimalMath::formatCurrency($result['gateway_loss'], 'USD')],
                ],
            ],
        ];
    }
}
