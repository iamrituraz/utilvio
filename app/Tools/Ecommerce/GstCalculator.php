<?php

namespace App\Tools\Ecommerce;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class GstCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'gst-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'GST & VAT Calculator',
            'short_description' => 'Calculate inclusive and exclusive GST/VAT with CGST/SGST and IGST breakdown using decimal precision.',
            'category' => 'business-tools',
            'tool_type' => 'calculator',
            'icon' => 'receipt',
            'is_featured' => true,
            'is_popular' => true,
            'methodology' => "Exclusive Tax: Tax = Net × (Rate / 100); Gross = Net + Tax.\nInclusive Tax: Net = Gross / (1 + Rate / 100); Tax = Gross - Net.\nFor intra-state India GST, tax splits evenly into CGST (50%) + SGST (50%).",
            'example_input' => [
                'amount' => 10000,
                'tax_rate' => 18,
                'calculation_type' => 'exclusive',
                'currency' => 'INR',
                'supply_type' => 'intra_state',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'amount', 'label' => 'Amount', 'type' => 'number', 'default' => 1000, 'min' => 0, 'step' => '0.01', 'col' => 4, 'required' => true],
            ['name' => 'tax_rate', 'label' => 'GST / VAT Rate (%)', 'type' => 'number', 'default' => 18, 'min' => 0, 'max' => 100, 'step' => '0.1', 'col' => 4, 'required' => true],
            ['name' => 'calculation_type', 'label' => 'Tax Mode', 'type' => 'select', 'options' => ['exclusive' => 'Add GST/VAT (Tax Exclusive)', 'inclusive' => 'Extract GST/VAT (Tax Inclusive)'], 'default' => 'exclusive', 'col' => 4],
            ['name' => 'currency', 'label' => 'Currency', 'type' => 'select', 'options' => ['INR' => 'INR (₹)', 'USD' => 'USD ($)', 'GBP' => 'GBP (£)', 'EUR' => 'EUR (€)'], 'default' => 'INR', 'col' => 6],
            ['name' => 'supply_type', 'label' => 'Supply Breakdown', 'type' => 'select', 'options' => ['intra_state' => 'Intra-State (CGST + SGST Split)', 'inter_state' => 'Inter-State / Standard VAT (Single Tax)'], 'default' => 'intra_state', 'col' => 6],
        ];
    }

    protected function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'calculation_type' => ['required', 'in:exclusive,inclusive'],
            'currency' => ['required', 'in:INR,USD,GBP,EUR'],
            'supply_type' => ['required', 'in:intra_state,inter_state'],
        ];
    }

    public function execute(array $input): array
    {
        $amount = DecimalMath::normalize($input['amount']);
        $rate = DecimalMath::normalize($input['tax_rate']);
        $rateDec = DecimalMath::div($rate, '100');

        if ($input['calculation_type'] === 'inclusive') {
            $divisor = DecimalMath::add('1', $rateDec);
            $net = DecimalMath::div($amount, $divisor);
            $tax = DecimalMath::sub($amount, $net);
            $gross = $amount;
        } else {
            $net = $amount;
            $tax = DecimalMath::mul($net, $rateDec);
            $gross = DecimalMath::add($net, $tax);
        }

        $halfTax = DecimalMath::div($tax, '2');

        return [
            'currency' => $input['currency'],
            'supply_type' => $input['supply_type'],
            'tax_rate' => DecimalMath::round($rate, 2),
            'net_amount' => DecimalMath::round($net, 2),
            'tax_amount' => DecimalMath::round($tax, 2),
            'cgst_amount' => $input['supply_type'] === 'intra_state' ? DecimalMath::round($halfTax, 2) : 0.0,
            'sgst_amount' => $input['supply_type'] === 'intra_state' ? DecimalMath::round($halfTax, 2) : 0.0,
            'igst_amount' => $input['supply_type'] === 'inter_state' ? DecimalMath::round($tax, 2) : 0.0,
            'gross_amount' => DecimalMath::round($gross, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        $cur = $result['currency'];
        $rows = [
            ['Net Base Amount', DecimalMath::formatCurrency($result['net_amount'], $cur)],
            ['Total Tax ('.$result['tax_rate'].'%)', DecimalMath::formatCurrency($result['tax_amount'], $cur)],
        ];

        if ($result['supply_type'] === 'intra_state') {
            $rows[] = ['CGST ('.($result['tax_rate'] / 2).'%)', DecimalMath::formatCurrency($result['cgst_amount'], $cur)];
            $rows[] = ['SGST ('.($result['tax_rate'] / 2).'%)', DecimalMath::formatCurrency($result['sgst_amount'], $cur)];
        } else {
            $rows[] = ['IGST / VAT ('.$result['tax_rate'].'%)', DecimalMath::formatCurrency($result['igst_amount'], $cur)];
        }

        $rows[] = ['Gross Total', DecimalMath::formatCurrency($result['gross_amount'], $cur)];

        return [
            'summary' => [
                ['label' => 'Net Amount', 'value' => DecimalMath::formatCurrency($result['net_amount'], $cur), 'accent' => 'body'],
                ['label' => 'Total Tax', 'value' => DecimalMath::formatCurrency($result['tax_amount'], $cur), 'accent' => 'warning'],
                ['label' => 'Gross Total', 'value' => DecimalMath::formatCurrency($result['gross_amount'], $cur), 'accent' => 'success'],
            ],
            'table' => [
                'title' => 'GST / VAT Invoice Breakdown',
                'headers' => ['Component', 'Amount'],
                'rows' => $rows,
            ],
        ];
    }
}
