<?php

namespace App\Tools\Cloud;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class CloudEgressCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'cloud-egress-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Cloud Egress & Bandwidth Cost Calculator',
            'short_description' => 'Estimate monthly and annual outbound data transfer costs across AWS, GCP, Azure, and zero-egress alternatives.',
            'category' => 'cloud-finops',
            'tool_type' => 'cloud',
            'icon' => 'cloud-upload',
            'is_popular' => true,
            'methodology' => 'Applies tiered internet egress rates (AWS ~$0.09/GB after 100GB free, GCP ~$0.12/GB, Azure ~$0.087/GB after 100GB free, Cloudflare R2 $0.00/GB egress) plus cross-AZ transfer.',
            'example_input' => ['provider' => 'aws', 'monthly_egress_gb' => 10000, 'cross_az_gb' => 2500],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'provider', 'label' => 'Cloud Provider', 'type' => 'select', 'options' => ['aws' => 'AWS ($0.09/GB after 100GB)', 'gcp' => 'Google Cloud ($0.12/GB)', 'azure' => 'Azure ($0.087/GB after 100GB)', 'r2' => 'Cloudflare R2 ($0.00/GB Egress)'], 'default' => 'aws', 'col' => 4],
            ['name' => 'monthly_egress_gb', 'label' => 'Internet Egress (GB / Month)', 'type' => 'number', 'default' => 5000, 'min' => 0, 'col' => 4, 'required' => true],
            ['name' => 'cross_az_gb', 'label' => 'Cross-AZ / Region Transfer (GB / Mo)', 'type' => 'number', 'default' => 1000, 'min' => 0, 'col' => 4],
        ];
    }

    protected function rules(): array
    {
        return [
            'provider' => ['required', 'in:aws,gcp,azure,r2'],
            'monthly_egress_gb' => ['required', 'numeric', 'min:0'],
            'cross_az_gb' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $gb = (float) $input['monthly_egress_gb'];
        $crossAz = (float) ($input['cross_az_gb'] ?? 0);

        $egressCost = match ($input['provider']) {
            'aws' => max(0, $gb - 100) * 0.09,
            'gcp' => $gb * 0.12,
            'azure' => max(0, $gb - 100) * 0.087,
            'r2' => 0.0,
        };
        $azCost = $input['provider'] === 'r2' ? 0.0 : $crossAz * 0.01;
        $total = $egressCost + $azCost;

        return [
            'internet_egress_cost' => round($egressCost, 2),
            'cross_az_cost' => round($azCost, 2),
            'monthly_total' => round($total, 2),
            'annual_total' => round($total * 12, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Internet Egress / Mo', 'value' => DecimalMath::formatCurrency($result['internet_egress_cost'], 'USD'), 'accent' => 'warning'],
                ['label' => 'Cross-AZ Transfer / Mo', 'value' => DecimalMath::formatCurrency($result['cross_az_cost'], 'USD'), 'accent' => 'body'],
                ['label' => 'Total Monthly Cost', 'value' => DecimalMath::formatCurrency($result['monthly_total'], 'USD'), 'accent' => 'primary'],
                ['label' => 'Annual Projection', 'value' => DecimalMath::formatCurrency($result['annual_total'], 'USD'), 'accent' => 'body'],
            ],
        ];
    }
}
