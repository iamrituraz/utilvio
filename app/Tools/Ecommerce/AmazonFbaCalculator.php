<?php

namespace App\Tools\Ecommerce;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class AmazonFbaCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'amazon-fba-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Amazon FBA Storage & Fulfillment Calculator',
            'short_description' => 'Estimate Amazon FBA referral fee, fulfillment fee, Q1–Q3 vs Q4 monthly storage fees, net profit, and ROI.',
            'category' => 'business-tools',
            'tool_type' => 'ecommerce',
            'icon' => 'package',
            'methodology' => 'Net FBA Profit = Selling Price - Referral Fee - FBA Fulfillment Fee - Monthly Storage Fee (per cubic foot) - Landed COGS - PPC Spend.',
            'example_input' => ['selling_price' => 39.99, 'cogs' => 11.00, 'referral_pct' => 15, 'fulfillment_fee' => 4.75, 'cubic_feet' => 0.15, 'season' => 'q1_q3', 'ppc_per_unit' => 3.50],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'selling_price', 'label' => 'Selling Price ($)', 'type' => 'number', 'default' => 35, 'min' => 0, 'step' => '0.01', 'col' => 4, 'required' => true],
            ['name' => 'cogs', 'label' => 'Landed Product Cost ($)', 'type' => 'number', 'default' => 10, 'min' => 0, 'step' => '0.01', 'col' => 4, 'required' => true],
            ['name' => 'referral_pct', 'label' => 'Referral Fee (%)', 'type' => 'number', 'default' => 15, 'min' => 0, 'max' => 50, 'step' => '0.1', 'col' => 4],
            ['name' => 'fulfillment_fee', 'label' => 'FBA Pick & Pack Fee ($)', 'type' => 'number', 'default' => 4.50, 'min' => 0, 'step' => '0.01', 'col' => 3],
            ['name' => 'cubic_feet', 'label' => 'Unit Volume (cu. ft.)', 'type' => 'number', 'default' => 0.12, 'min' => 0, 'step' => '0.01', 'col' => 3],
            ['name' => 'season', 'label' => 'Storage Season', 'type' => 'select', 'options' => ['q1_q3' => 'Jan–Sep ($0.78/cu ft)', 'q4' => 'Oct–Dec Peak ($2.40/cu ft)'], 'default' => 'q1_q3', 'col' => 3],
            ['name' => 'ppc_per_unit', 'label' => 'PPC Ad Cost / Unit ($)', 'type' => 'number', 'default' => 3.00, 'min' => 0, 'step' => '0.01', 'col' => 3],
        ];
    }

    protected function rules(): array
    {
        return [
            'selling_price' => ['required', 'numeric', 'min:0'],
            'cogs' => ['required', 'numeric', 'min:0'],
            'referral_pct' => ['required', 'numeric', 'min:0', 'max:50'],
            'fulfillment_fee' => ['required', 'numeric', 'min:0'],
            'cubic_feet' => ['required', 'numeric', 'min:0'],
            'season' => ['required', 'in:q1_q3,q4'],
            'ppc_per_unit' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $price = (float) $input['selling_price'];
        $cogs = (float) $input['cogs'];
        $referral = $price * ((float) $input['referral_pct'] / 100);
        $fulfillment = (float) $input['fulfillment_fee'];
        $storageRate = $input['season'] === 'q4' ? 2.40 : 0.78;
        $storage = (float) $input['cubic_feet'] * $storageRate;
        $ppc = (float) ($input['ppc_per_unit'] ?? 0);

        $totalFees = $referral + $fulfillment + $storage;
        $netProfit = $price - $totalFees - $cogs - $ppc;

        return [
            'referral_fee' => round($referral, 2),
            'fulfillment_fee' => round($fulfillment, 2),
            'storage_fee' => round($storage, 2),
            'total_amazon_fees' => round($totalFees, 2),
            'net_profit' => round($netProfit, 2),
            'margin_pct' => $price > 0 ? round(($netProfit / $price) * 100, 1) : 0.0,
            'roi_pct' => $cogs > 0 ? round(($netProfit / $cogs) * 100, 1) : 0.0,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Total Amazon Fees', 'value' => DecimalMath::formatCurrency($result['total_amazon_fees'], 'USD'), 'accent' => 'warning'],
                ['label' => 'Net Profit / Unit', 'value' => DecimalMath::formatCurrency($result['net_profit'], 'USD'), 'accent' => $result['net_profit'] >= 0 ? 'success' : 'danger'],
                ['label' => 'Net Margin', 'value' => $result['margin_pct'].'%', 'accent' => 'primary'],
                ['label' => 'COGS ROI', 'value' => $result['roi_pct'].'%', 'accent' => 'body'],
            ],
            'table' => [
                'title' => 'Amazon Fee Breakdown',
                'headers' => ['Fee Component', 'Amount'],
                'rows' => [
                    ['Referral Fee', DecimalMath::formatCurrency($result['referral_fee'], 'USD')],
                    ['FBA Fulfillment Fee', DecimalMath::formatCurrency($result['fulfillment_fee'], 'USD')],
                    ['Monthly Storage Fee', DecimalMath::formatCurrency($result['storage_fee'], 'USD')],
                ],
            ],
        ];
    }
}
