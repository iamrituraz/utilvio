<?php

namespace App\Tools\India;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class GstInvoiceCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'gst-invoice-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'India GST Invoice Line-Item Calculator',
            'short_description' => 'Compute multi-item GST invoices with per-line discounts, HSN tax slabs (5%/12%/18%/28%), CGST+SGST or IGST totals, and PDF download.',
            'category' => 'india-calculators',
            'tool_type' => 'india',
            'icon' => 'file-text',
            'methodology' => 'Computes Taxable Value = (Qty × Rate) - Discount per line item, applies line GST %, and aggregates CGST + SGST (intra-state) or IGST (inter-state).',
            'example_input' => [
                'supply_type' => 'intra_state',
                'line_items' => "Web Development Retainer, 1, 50000, 0, 18\nCloud Hosting Setup, 2, 7500, 1000, 18\nPrinted Guidebook, 5, 600, 0, 5",
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'supply_type', 'label' => 'Place of Supply', 'type' => 'select', 'options' => ['intra_state' => 'Intra-State (CGST + SGST)', 'inter_state' => 'Inter-State (IGST)'], 'default' => 'intra_state', 'col' => 12],
            ['name' => 'line_items', 'label' => 'Items (Description, Qty, Unit Rate, Discount, GST %)', 'type' => 'textarea', 'rows' => 5, 'default' => "Consulting Service, 1, 25000, 0, 18\nSoftware License, 2, 4000, 500, 18", 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'supply_type' => ['required', 'in:intra_state,inter_state'],
            'line_items' => ['required', 'string', 'max:50000'],
        ];
    }

    public function execute(array $input): array
    {
        $rows = [];
        $totalTaxable = 0.0;
        $totalGst = 0.0;

        foreach (preg_split('/\r\n|\r|\n/', trim($input['line_items'])) ?: [] as $line) {
            $p = array_map('trim', explode(',', $line));
            if (count($p) < 5) {
                continue;
            }
            $qty = max(0, (float) $p[1]);
            $rate = max(0, (float) $p[2]);
            $disc = max(0, (float) $p[3]);
            $gstPct = max(0, min(100, (float) $p[4]));

            $taxable = max(0, ($qty * $rate) - $disc);
            $gstAmt = $taxable * ($gstPct / 100);
            $lineTotal = $taxable + $gstAmt;

            $totalTaxable += $taxable;
            $totalGst += $gstAmt;

            $rows[] = [
                $p[0],
                $qty,
                DecimalMath::formatCurrency($rate, 'INR'),
                DecimalMath::formatCurrency($taxable, 'INR'),
                $gstPct.'%',
                DecimalMath::formatCurrency($gstAmt, 'INR'),
                DecimalMath::formatCurrency($lineTotal, 'INR'),
            ];
        }

        return [
            'supply_type' => $input['supply_type'],
            'total_taxable' => round($totalTaxable, 2),
            'total_gst' => round($totalGst, 2),
            'cgst' => $input['supply_type'] === 'intra_state' ? round($totalGst / 2, 2) : 0.0,
            'sgst' => $input['supply_type'] === 'intra_state' ? round($totalGst / 2, 2) : 0.0,
            'igst' => $input['supply_type'] === 'inter_state' ? round($totalGst, 2) : 0.0,
            'grand_total' => round($totalTaxable + $totalGst, 2),
            'rows' => $rows,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Taxable Subtotal', 'value' => DecimalMath::formatCurrency($result['total_taxable'], 'INR'), 'accent' => 'body'],
                ['label' => $result['supply_type'] === 'intra_state' ? 'CGST + SGST' : 'IGST', 'value' => DecimalMath::formatCurrency($result['total_gst'], 'INR'), 'accent' => 'warning'],
                ['label' => 'Invoice Grand Total', 'value' => DecimalMath::formatCurrency($result['grand_total'], 'INR'), 'accent' => 'success'],
            ],
            'table' => [
                'title' => 'GST Invoice Line Breakdown (Download PDF above)',
                'headers' => ['Description', 'Qty', 'Rate', 'Taxable', 'GST %', 'GST Amt', 'Total'],
                'rows' => $result['rows'],
            ],
        ];
    }
}
