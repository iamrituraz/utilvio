<?php

namespace App\Tools\Cloud;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class DatabaseHostingCostCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'database-hosting-cost-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Managed Database Hosting Cost Calculator',
            'short_description' => 'Estimate monthly managed MySQL/PostgreSQL costs across compute instances, high-availability replicas, SSD storage, and automated backups.',
            'category' => 'cloud-finops',
            'tool_type' => 'cloud',
            'icon' => 'database',
            'methodology' => 'Sums primary compute instance cost × (1 + Read Replicas) × HA Multiplier (2x for Multi-AZ) + Storage GB rate + Excess Backup GB.',
            'example_input' => ['hourly_instance_rate' => 0.24, 'replicas' => 1, 'multi_az' => true, 'storage_gb' => 250, 'storage_rate_gb' => 0.115],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'hourly_instance_rate', 'label' => 'Compute Instance Rate ($ / hr)', 'type' => 'number', 'default' => 0.18, 'min' => 0, 'step' => '0.01', 'col' => 4, 'required' => true],
            ['name' => 'replicas', 'label' => 'Read Replicas', 'type' => 'number', 'default' => 1, 'min' => 0, 'max' => 15, 'col' => 4],
            ['name' => 'storage_gb', 'label' => 'Allocated SSD Storage (GB)', 'type' => 'number', 'default' => 200, 'min' => 1, 'col' => 4, 'required' => true],
            ['name' => 'storage_rate_gb', 'label' => 'Storage Rate ($ / GB / mo)', 'type' => 'number', 'default' => 0.115, 'min' => 0, 'step' => '0.005', 'col' => 6],
            ['name' => 'multi_az', 'label' => 'Multi-AZ High Availability Standby (2x primary compute)', 'type' => 'checkbox', 'default' => true, 'col' => 6],
        ];
    }

    protected function rules(): array
    {
        return [
            'hourly_instance_rate' => ['required', 'numeric', 'min:0'],
            'replicas' => ['nullable', 'integer', 'min:0', 'max:20'],
            'storage_gb' => ['required', 'numeric', 'min:1'],
            'storage_rate_gb' => ['required', 'numeric', 'min:0'],
            'multi_az' => ['nullable', 'boolean'],
        ];
    }

    public function execute(array $input): array
    {
        $primaryMonthly = (float) $input['hourly_instance_rate'] * 730;
        $haCost = ! empty($input['multi_az']) ? $primaryMonthly : 0.0;
        $replicasCost = $primaryMonthly * (int) ($input['replicas'] ?? 0);
        $storageNodes = 1 + (! empty($input['multi_az']) ? 1 : 0) + (int) ($input['replicas'] ?? 0);
        $storageCost = (float) $input['storage_gb'] * (float) $input['storage_rate_gb'] * $storageNodes;
        $total = $primaryMonthly + $haCost + $replicasCost + $storageCost;

        return [
            'compute_cost' => round($primaryMonthly + $haCost + $replicasCost, 2),
            'storage_cost' => round($storageCost, 2),
            'monthly_total' => round($total, 2),
            'annual_total' => round($total * 12, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Compute & Replicas / Mo', 'value' => DecimalMath::formatCurrency($result['compute_cost'], 'USD'), 'accent' => 'body'],
                ['label' => 'Storage / Mo', 'value' => DecimalMath::formatCurrency($result['storage_cost'], 'USD'), 'accent' => 'body'],
                ['label' => 'Total Monthly Cost', 'value' => DecimalMath::formatCurrency($result['monthly_total'], 'USD'), 'accent' => 'primary'],
                ['label' => 'Annual Projection', 'value' => DecimalMath::formatCurrency($result['annual_total'], 'USD'), 'accent' => 'warning'],
            ],
        ];
    }
}
