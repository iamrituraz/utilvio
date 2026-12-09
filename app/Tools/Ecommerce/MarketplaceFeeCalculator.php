<?php

namespace App\Tools\Ecommerce;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class MarketplaceFeeCalculator extends AbstractTool
{
    private const MARKETPLACE_PRESETS = [
        'etsy' => ['label' => 'Etsy (6.5% transaction + 3% + $0.25 processing + $0.20 listing)', 'referral_pct' => 6.5, 'payment_pct' => 3.0, 'payment_fixed' => 0.25, 'listing_fixed' => 0.20],
        'amazon' => ['label' => 'Amazon (15% referral fee)', 'referral_pct' => 15.0, 'payment_pct' => 0.0, 'payment_fixed' => 0.0, 'listing_fixed' => 0.0],
        'shopify' => ['label' => 'Shopify Basic (0% platform + 2.9% + $0.30 Shopify Payments)', 'referral_pct' => 0.0, 'payment_pct' => 2.9, 'payment_fixed' => 0.30, 'listing_fixed' => 0.0],
        'ebay' => ['label' => 'eBay (13.25% final value + $0.30 per order)', 'referral_pct' => 13.25, 'payment_pct' => 0.0, 'payment_fixed' => 0.30, 'listing_fixed' => 0.0],
        'gumroad' => ['label' => 'Gumroad (10% flat + 2.9% + $0.30 processing)', 'referral_pct' => 10.0, 'payment_pct' => 2.9, 'payment_fixed' => 0.30, 'listing_fixed' => 0.0],
        'custom' => ['label' => 'Custom Marketplace Rate', 'referral_pct' => 10.0, 'payment_pct' => 2.9, 'payment_fixed' => 0.30, 'listing_fixed' => 0.0],
    ];

    public function getSlug(): string
    {
        return 'marketplace-fee-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Marketplace Fee & Net Profit Calculator',
            'short_description' => 'Calculate Etsy, Amazon, Shopify, eBay, and Gumroad fees, shipping, ad spend, returns, net profit, and margin.',
            'category' => 'business-tools',
            'tool_type' => 'ecommerce',
            'icon' => 'shopping-bag',
            'is_featured' => true,
            'is_popular' => true,
            'methodology' => 'Gross Revenue = Item Price + Shipping Charged. Marketplace Referral + Payment Fees are deducted alongside Product COGS, Actual Shipping Cost, Ad Cost per Order, and Expected Return Allowance.',
            'example_input' => [
                'marketplace' => 'etsy',
                'currency' => 'USD',
                'selling_price' => 45.00,
                'shipping_charged' => 5.00,
                'cogs' => 14.00,
                'shipping_cost' => 6.00,
                'ad_spend_per_order' => 4.50,
                'return_rate_pct' => 3.0,
                'custom_fee_pct' => 10.0,
            ],
        ];
    }

    public function getInputSchema(): array
    {
        $marketOpts = [];
        foreach (self::MARKETPLACE_PRESETS as $key => $preset) {
            $marketOpts[$key] = $preset['label'];
        }

        return [
            ['name' => 'marketplace', 'label' => 'Marketplace', 'type' => 'select', 'options' => $marketOpts, 'default' => 'etsy', 'col' => 8, 'required' => true],
            ['name' => 'currency', 'label' => 'Currency', 'type' => 'select', 'options' => ['USD' => 'USD ($)', 'INR' => 'INR (₹)', 'EUR' => 'EUR (€)', 'GBP' => 'GBP (£)'], 'default' => 'USD', 'col' => 4],
            ['name' => 'selling_price', 'label' => 'Item Selling Price', 'type' => 'number', 'default' => 45, 'min' => 0, 'step' => '0.01', 'col' => 4, 'required' => true],
            ['name' => 'shipping_charged', 'label' => 'Shipping Charged to Buyer', 'type' => 'number', 'default' => 5, 'min' => 0, 'step' => '0.01', 'col' => 4],
            ['name' => 'cogs', 'label' => 'Product Cost (COGS)', 'type' => 'number', 'default' => 15, 'min' => 0, 'step' => '0.01', 'col' => 4, 'required' => true],
            ['name' => 'shipping_cost', 'label' => 'Actual Shipping Cost', 'type' => 'number', 'default' => 6, 'min' => 0, 'step' => '0.01', 'col' => 4],
            ['name' => 'ad_spend_per_order', 'label' => 'Ad Spend / Order', 'type' => 'number', 'default' => 4, 'min' => 0, 'step' => '0.01', 'col' => 4],
            ['name' => 'return_rate_pct', 'label' => 'Return Allowance (%)', 'type' => 'number', 'default' => 2, 'min' => 0, 'max' => 100, 'step' => '0.1', 'col' => 4],
            ['name' => 'custom_fee_pct', 'label' => 'Custom Fee Override (%)', 'type' => 'number', 'default' => 10, 'min' => 0, 'max' => 100, 'step' => '0.1', 'col' => 12, 'help' => 'Applied only when "Custom Marketplace Rate" is selected.'],
        ];
    }

    protected function rules(): array
    {
        return [
            'marketplace' => ['required', 'in:etsy,amazon,shopify,ebay,gumroad,custom'],
            'currency' => ['required', 'in:USD,INR,EUR,GBP'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'shipping_charged' => ['nullable', 'numeric', 'min:0'],
            'cogs' => ['required', 'numeric', 'min:0'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'ad_spend_per_order' => ['nullable', 'numeric', 'min:0'],
            'return_rate_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'custom_fee_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function execute(array $input): array
    {
        $preset = self::MARKETPLACE_PRESETS[$input['marketplace']];
        $referralPct = $input['marketplace'] === 'custom'
            ? (string) ($input['custom_fee_pct'] ?? 10)
            : (string) $preset['referral_pct'];

        $price = DecimalMath::normalize($input['selling_price']);
        $shipCharged = DecimalMath::normalize($input['shipping_charged'] ?? 0);
        $grossRevenue = DecimalMath::add($price, $shipCharged);

        $referralFee = DecimalMath::mul($grossRevenue, DecimalMath::div($referralPct, '100'));
        $paymentFee = DecimalMath::add(
            DecimalMath::mul($grossRevenue, DecimalMath::div((string) $preset['payment_pct'], '100')),
            (string) $preset['payment_fixed']
        );
        $listingFee = DecimalMath::normalize($preset['listing_fixed']);
        $totalPlatformFees = DecimalMath::add(DecimalMath::add($referralFee, $paymentFee), $listingFee);

        $cogs = DecimalMath::normalize($input['cogs']);
        $shipCost = DecimalMath::normalize($input['shipping_cost'] ?? 0);
        $adSpend = DecimalMath::normalize($input['ad_spend_per_order'] ?? 0);
        $returnAllowance = DecimalMath::mul($grossRevenue, DecimalMath::div((string) ($input['return_rate_pct'] ?? 0), '100'));

        $totalCosts = DecimalMath::add(
            DecimalMath::add($totalPlatformFees, $cogs),
            DecimalMath::add(DecimalMath::add($shipCost, $adSpend), $returnAllowance)
        );

        $netProfit = DecimalMath::sub($grossRevenue, $totalCosts);
        $marginPct = bccomp($grossRevenue, '0', 8) > 0
            ? DecimalMath::mul(DecimalMath::div($netProfit, $grossRevenue), '100')
            : '0';

        return [
            'currency' => $input['currency'],
            'marketplace' => $input['marketplace'],
            'gross_revenue' => DecimalMath::round($grossRevenue, 2),
            'referral_fee' => DecimalMath::round($referralFee, 2),
            'payment_fee' => DecimalMath::round($paymentFee, 2),
            'listing_fee' => DecimalMath::round($listingFee, 2),
            'total_platform_fees' => DecimalMath::round($totalPlatformFees, 2),
            'return_allowance' => DecimalMath::round($returnAllowance, 2),
            'total_costs' => DecimalMath::round($totalCosts, 2),
            'net_profit' => DecimalMath::round($netProfit, 2),
            'profit_margin_pct' => DecimalMath::round($marginPct, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        $cur = $result['currency'];

        return [
            'summary' => [
                ['label' => 'Gross Revenue', 'value' => DecimalMath::formatCurrency($result['gross_revenue'], $cur), 'accent' => 'body'],
                ['label' => 'Platform & Payment Fees', 'value' => DecimalMath::formatCurrency($result['total_platform_fees'], $cur), 'accent' => 'warning'],
                ['label' => 'Total Costs', 'value' => DecimalMath::formatCurrency($result['total_costs'], $cur), 'accent' => 'body'],
                ['label' => 'Net Profit', 'value' => DecimalMath::formatCurrency($result['net_profit'], $cur), 'accent' => $result['net_profit'] >= 0 ? 'success' : 'danger'],
                ['label' => 'Net Margin', 'value' => number_format($result['profit_margin_pct'], 2).'%', 'accent' => 'primary'],
            ],
            'table' => [
                'title' => 'Fee & Cost Breakdown',
                'headers' => ['Line Item', 'Amount'],
                'rows' => [
                    ['Gross Order Revenue', DecimalMath::formatCurrency($result['gross_revenue'], $cur)],
                    ['Marketplace Referral / Transaction Fee', DecimalMath::formatCurrency($result['referral_fee'], $cur)],
                    ['Payment Processing Fee', DecimalMath::formatCurrency($result['payment_fee'], $cur)],
                    ['Listing Fee', DecimalMath::formatCurrency($result['listing_fee'], $cur)],
                    ['Return Allowance', DecimalMath::formatCurrency($result['return_allowance'], $cur)],
                    ['Net Profit per Order', DecimalMath::formatCurrency($result['net_profit'], $cur)],
                ],
            ],
            'chart' => [
                'type' => 'doughnut',
                'labels' => ['Net Profit', 'Platform Fees', 'Other Costs'],
                'datasets' => [[
                    'data' => [
                        max(0, $result['net_profit']),
                        $result['total_platform_fees'],
                        max(0, $result['total_costs'] - $result['total_platform_fees']),
                    ],
                    'backgroundColor' => ['#16a34a', '#f59e0b', '#64748b'],
                ]],
            ],
        ];
    }
}
