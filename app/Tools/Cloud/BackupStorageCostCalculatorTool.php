<?php

namespace App\Tools\Cloud;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class BackupStorageCostCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'backup-storage-cost-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Backup Storage & Retention Cost Calculator',
            'short_description' => 'Calculate cumulative incremental backup GB and monthly storage costs across retention days, daily churn %, compression, and geo-replication.',
            'category' => 'cloud-finops',
            'tool_type' => 'cloud',
            'icon' => 'archive',
            'methodology' => 'Stored GB = (Full Base GB + (Full Base GB × Daily Change% × (Retention Days - 1))) / Compression Ratio × Replication Factor.',
            'example_input' => ['source_gb' => 500, 'daily_change_pct' => 3, 'retention_days' => 30, 'compression_ratio' => 2.0, 'rate_per_gb' => 0.023, 'geo_replicated' => true],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'source_gb', 'label' => 'Source Dataset (GB)', 'type' => 'number', 'default' => 500, 'min' => 1, 'col' => 4, 'required' => true],
            ['name' => 'daily_change_pct', 'label' => 'Daily Change Rate (%)', 'type' => 'number', 'default' => 2.5, 'min' => 0, 'max' => 100, 'step' => '0.5', 'col' => 4, 'required' => true],
            ['name' => 'retention_days', 'label' => 'Retention Window (Days)', 'type' => 'number', 'default' => 30, 'min' => 1, 'max' => 3650, 'col' => 4, 'required' => true],
            ['name' => 'compression_ratio', 'label' => 'Compression Ratio (e.g. 2.0x)', 'type' => 'number', 'default' => 1.8, 'min' => 1, 'max' => 20, 'step' => '0.1', 'col' => 4],
            ['name' => 'rate_per_gb', 'label' => 'Storage Rate ($ / GB / mo)', 'type' => 'number', 'default' => 0.023, 'min' => 0, 'step' => '0.001', 'col' => 4],
            ['name' => 'geo_replicated', 'label' => 'Cross-Region Copy (2x storage)', 'type' => 'checkbox', 'default' => false, 'col' => 4],
        ];
    }

    protected function rules(): array
    {
        return [
            'source_gb' => ['required', 'numeric', 'min:1'],
            'daily_change_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'retention_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'compression_ratio' => ['required', 'numeric', 'min:1', 'max:20'],
            'rate_per_gb' => ['required', 'numeric', 'min:0'],
            'geo_replicated' => ['nullable', 'boolean'],
        ];
    }

    public function execute(array $input): array
    {
        $base = (float) $input['source_gb'];
        $churn = (float) $input['daily_change_pct'] / 100;
        $days = (int) $input['retention_days'];
        $rawChainGb = $base + ($base * $churn * max(0, $days - 1));
        $compressedGb = $rawChainGb / (float) $input['compression_ratio'];
        $totalStoredGb = $compressedGb * (! empty($input['geo_replicated']) ? 2 : 1);
        $monthlyCost = $totalStoredGb * (float) $input['rate_per_gb'];

        return [
            'total_stored_gb' => round($totalStoredGb, 1),
            'monthly_cost' => round($monthlyCost, 2),
            'annual_cost' => round($monthlyCost * 12, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Total Backup Footprint', 'value' => number_format($result['total_stored_gb'], 1).' GB', 'accent' => 'primary'],
                ['label' => 'Monthly Backup Cost', 'value' => DecimalMath::formatCurrency($result['monthly_cost'], 'USD'), 'accent' => 'success'],
                ['label' => 'Annual Projection', 'value' => DecimalMath::formatCurrency($result['annual_cost'], 'USD'), 'accent' => 'body'],
            ],
        ];
    }
}
