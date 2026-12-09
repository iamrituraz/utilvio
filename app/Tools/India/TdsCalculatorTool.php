<?php

namespace App\Tools\India;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class TdsCalculatorTool extends AbstractTool
{
    private const SECTIONS = [
        '194J_prof' => ['label' => '194J — Professional Fees (10%)', 'rate' => 10.0, 'threshold' => 30000],
        '194J_tech' => ['label' => '194J — Technical Services (2%)', 'rate' => 2.0, 'threshold' => 30000],
        '194C_ind' => ['label' => '194C — Contractor Individual/HUF (1%)', 'rate' => 1.0, 'threshold' => 30000],
        '194C_comp' => ['label' => '194C — Contractor Company/Firm (2%)', 'rate' => 2.0, 'threshold' => 30000],
        '194H' => ['label' => '194H — Commission / Brokerage (2%)', 'rate' => 2.0, 'threshold' => 15000],
        '194I_prop' => ['label' => '194I(b) — Rent Land/Building (10%)', 'rate' => 10.0, 'threshold' => 240000],
        '194A' => ['label' => '194A — Interest other than securities (10%)', 'rate' => 10.0, 'threshold' => 40000],
    ];

    public function getSlug(): string
    {
        return 'tds-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'India TDS Calculator',
            'short_description' => 'Calculate Tax Deducted at Source (TDS) across Sections 194J, 194C, 194H, 194I, and 194A with PAN/No-PAN rate rules.',
            'category' => 'india-calculators',
            'tool_type' => 'india',
            'icon' => 'scissors',
            'methodology' => 'Applies standard statutory TDS rate per Income Tax section (or 20% under Section 206AA if PAN is unavailable) on payment excluding GST.',
            'example_input' => ['section' => '194J_prof', 'gross_amount' => 100000, 'pan_available' => true],
        ];
    }

    public function getInputSchema(): array
    {
        $opts = array_map(fn ($s) => $s['label'], self::SECTIONS);

        return [
            ['name' => 'section', 'label' => 'TDS Section', 'type' => 'select', 'options' => $opts, 'default' => '194J_prof', 'col' => 6],
            ['name' => 'gross_amount', 'label' => 'Payment Amount excl. GST (₹)', 'type' => 'number', 'default' => 50000, 'min' => 0, 'col' => 6, 'required' => true],
            ['name' => 'pan_available', 'label' => 'Deductee PAN Provided (if unchecked, 20% u/s 206AA applies)', 'type' => 'checkbox', 'default' => true, 'col' => 12],
        ];
    }

    protected function rules(): array
    {
        return [
            'section' => ['required', 'in:'.implode(',', array_keys(self::SECTIONS))],
            'gross_amount' => ['required', 'numeric', 'min:0'],
            'pan_available' => ['nullable', 'boolean'],
        ];
    }

    public function execute(array $input): array
    {
        $cfg = self::SECTIONS[$input['section']];
        $rate = ! empty($input['pan_available']) ? $cfg['rate'] : max(20.0, $cfg['rate']);
        $gross = (float) $input['gross_amount'];
        $tds = $gross * ($rate / 100);
        $net = $gross - $tds;

        return [
            'rate_pct' => $rate,
            'tds_amount' => round($tds, 2),
            'net_payable' => round($net, 2),
            'threshold' => $cfg['threshold'],
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Applicable TDS Rate', 'value' => $result['rate_pct'].'%', 'accent' => 'primary'],
                ['label' => 'TDS Deducted', 'value' => DecimalMath::formatCurrency($result['tds_amount'], 'INR'), 'accent' => 'warning'],
                ['label' => 'Net Payable Amount', 'value' => DecimalMath::formatCurrency($result['net_payable'], 'INR'), 'accent' => 'success'],
            ],
            'notes' => ['Standard single/aggregate annual exemption threshold reference: '.DecimalMath::formatCurrency($result['threshold'], 'INR').' (verify aggregate payments across the financial year).'],
        ];
    }
}
