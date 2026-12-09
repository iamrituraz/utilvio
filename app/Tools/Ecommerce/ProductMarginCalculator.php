<?php

namespace App\Tools\Ecommerce;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class ProductMarginCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'product-margin-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Product Pricing & Margin Calculator',
            'short_description' => 'Compute selling price from target margin or gross margin & markup from unit cost and price.',
            'category' => 'business-tools',
            'tool_type' => 'calculator',
            'icon' => 'percent',
            'is_featured' => true,
            'is_popular' => true,
            'methodology' => "Gross Margin (%) = ((Revenue - Cost) / Revenue) × 100\nMarkup (%) = ((Revenue - Cost) / Cost) × 100\nTarget Price = Cost / (1 - Target Margin % / 100)",
            'example_input' => [
                'mode' => 'from_price',
                'currency' => 'USD',
                'unit_cost' => 22.50,
                'selling_price' => 45.00,
                'target_margin_pct' => 50.0,
                'discount_pct' => 10.0,
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'mode', 'label' => 'Calculation Mode', 'type' => 'select', 'options' => ['from_price' => 'Calculate Margin from Selling Price', 'from_margin' => 'Calculate Selling Price from Target Margin %'], 'default' => 'from_price', 'col' => 8, 'required' => true],
            ['name' => 'currency', 'label' => 'Currency', 'type' => 'select', 'options' => ['USD' => 'USD ($)', 'INR' => 'INR (₹)', 'EUR' => 'EUR (€)', 'GBP' => 'GBP (£)'], 'default' => 'USD', 'col' => 4],
            ['name' => 'unit_cost', 'label' => 'Unit Cost (COGS)', 'type' => 'number', 'default' => 20, 'min' => 0, 'step' => '0.01', 'col' => 4, 'required' => true],
            ['name' => 'selling_price', 'label' => 'Selling Price', 'type' => 'number', 'default' => 40, 'min' => 0, 'step' => '0.01', 'col' => 4],
            ['name' => 'target_margin_pct', 'label' => 'Target Margin (%)', 'type' => 'number', 'default' => 50, 'min' => 0, 'max' => 99.9, 'step' => '0.1', 'col' => 4],
            ['name' => 'discount_pct', 'label' => 'Promo Discount Scenario (%)', 'type' => 'number', 'default' => 10, 'min' => 0, 'max' => 99, 'step' => '0.5', 'col' => 12],
        ];
    }

    protected function rules(): array
    {
        return [
            'mode' => ['required', 'in:from_price,from_margin'],
            'currency' => ['required', 'in:USD,INR,EUR,GBP'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required_if:mode,from_price', 'nullable', 'numeric', 'min:0'],
            'target_margin_pct' => ['required_if:mode,from_margin', 'nullable', 'numeric', 'min:0', 'max:99.9'],
            'discount_pct' => ['nullable', 'numeric', 'min:0', 'max:99'],
        ];
    }

    public function execute(array $input): array
    {
        $cost = DecimalMath::normalize($input['unit_cost']);

        if ($input['mode'] === 'from_margin') {
            $marginDec = DecimalMath::div((string) $input['target_margin_pct'], '100');
            $price = DecimalMath::div($cost, DecimalMath::sub('1', $marginDec));
        } else {
            $price = DecimalMath::normalize($input['selling_price'] ?? 0);
        }

        $profit = DecimalMath::sub($price, $cost);
        $marginPct = bccomp($price, '0', 8) > 0 ? DecimalMath::mul(DecimalMath::div($profit, $price), '100') : '0';
        $markupPct = bccomp($cost, '0', 8) > 0 ? DecimalMath::mul(DecimalMath::div($profit, $cost), '100') : '0';

        $discount = DecimalMath::div((string) ($input['discount_pct'] ?? 0), '100');
        $discountedPrice = DecimalMath::mul($price, DecimalMath::sub('1', $discount));
        $discountedProfit = DecimalMath::sub($discountedPrice, $cost);
        $discountedMarginPct = bccomp($discountedPrice, '0', 8) > 0
            ? DecimalMath::mul(DecimalMath::div($discountedProfit, $discountedPrice), '100')
            : '0';

        return [
            'currency' => $input['currency'],
            'unit_cost' => DecimalMath::round($cost, 2),
            'selling_price' => DecimalMath::round($price, 2),
            'gross_profit' => DecimalMath::round($profit, 2),
            'gross_margin_pct' => DecimalMath::round($marginPct, 2),
            'markup_pct' => DecimalMath::round($markupPct, 2),
            'discounted_price' => DecimalMath::round($discountedPrice, 2),
            'discounted_profit' => DecimalMath::round($discountedProfit, 2),
            'discounted_margin_pct' => DecimalMath::round($discountedMarginPct, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        $cur = $result['currency'];

        return [
            'summary' => [
                ['label' => 'Selling Price', 'value' => DecimalMath::formatCurrency($result['selling_price'], $cur), 'accent' => 'primary'],
                ['label' => 'Gross Profit', 'value' => DecimalMath::formatCurrency($result['gross_profit'], $cur), 'accent' => $result['gross_profit'] >= 0 ? 'success' : 'danger'],
                ['label' => 'Gross Margin', 'value' => number_format($result['gross_margin_pct'], 2).'%', 'accent' => 'success'],
                ['label' => 'Markup', 'value' => number_format($result['markup_pct'], 2).'%', 'accent' => 'body'],
                ['label' => 'After Promo Price', 'value' => DecimalMath::formatCurrency($result['discounted_price'], $cur), 'accent' => 'body'],
                ['label' => 'After Promo Margin', 'value' => number_format($result['discounted_margin_pct'], 2).'%', 'accent' => 'warning'],
            ],
            'table' => [
                'title' => 'Pricing Scenario Comparison',
                'headers' => ['Scenario', 'Price', 'Profit', 'Margin %'],
                'rows' => [
                    ['Standard Retail', DecimalMath::formatCurrency($result['selling_price'], $cur), DecimalMath::formatCurrency($result['gross_profit'], $cur), number_format($result['gross_margin_pct'], 2).'%'],
                    ['Discounted Promo', DecimalMath::formatCurrency($result['discounted_price'], $cur), DecimalMath::formatCurrency($result['discounted_profit'], $cur), number_format($result['discounted_margin_pct'], 2).'%'],
                ],
            ],
        ];
    }
}
