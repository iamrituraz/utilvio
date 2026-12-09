<?php

namespace App\Tools\Cloud;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class GpuCloudCostCalculatorTool extends AbstractTool
{
    private const GPUS = [
        'h100' => ['label' => 'NVIDIA H100 80GB (~$2.89/hr)', 'hourly' => 2.89],
        'a100_80' => ['label' => 'NVIDIA A100 80GB (~$1.79/hr)', 'hourly' => 1.79],
        'l40s' => ['label' => 'NVIDIA L40S 48GB (~$1.14/hr)', 'hourly' => 1.14],
        'rtx4090' => ['label' => 'NVIDIA RTX 4090 24GB (~$0.44/hr)', 'hourly' => 0.44],
        't4' => ['label' => 'NVIDIA T4 16GB (~$0.35/hr)', 'hourly' => 0.35],
    ];

    public function getSlug(): string
    {
        return 'gpu-cloud-cost-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'GPU Cloud Compute Cost Calculator',
            'short_description' => 'Estimate hourly, monthly, and annual cloud GPU spend for H100, A100, L40S, RTX 4090, and T4 clusters with spot discounts.',
            'category' => 'cloud-finops',
            'tool_type' => 'cloud',
            'icon' => 'cpu',
            'is_featured' => true,
            'methodology' => 'Monthly Compute = GPUs × Reference Hourly Rate × (1 - Spot/Reserved Discount %) × Hours/Day × Days/Month.',
            'example_input' => ['gpu_model' => 'a100_80', 'gpu_count' => 4, 'hours_per_day' => 24, 'days_per_month' => 30, 'discount_pct' => 20],
        ];
    }

    public function getInputSchema(): array
    {
        $opts = array_map(fn ($g) => $g['label'], self::GPUS);

        return [
            ['name' => 'gpu_model', 'label' => 'GPU Model', 'type' => 'select', 'options' => $opts, 'default' => 'a100_80', 'col' => 6],
            ['name' => 'gpu_count', 'label' => 'Number of GPUs', 'type' => 'number', 'default' => 2, 'min' => 1, 'col' => 3, 'required' => true],
            ['name' => 'hours_per_day', 'label' => 'Hours / Day', 'type' => 'number', 'default' => 24, 'min' => 1, 'max' => 24, 'col' => 3, 'required' => true],
            ['name' => 'days_per_month', 'label' => 'Days / Month', 'type' => 'number', 'default' => 30, 'min' => 1, 'max' => 31, 'col' => 6],
            ['name' => 'discount_pct', 'label' => 'Spot / Reserved Discount (%)', 'type' => 'number', 'default' => 0, 'min' => 0, 'max' => 90, 'col' => 6],
        ];
    }

    protected function rules(): array
    {
        return [
            'gpu_model' => ['required', 'in:'.implode(',', array_keys(self::GPUS))],
            'gpu_count' => ['required', 'integer', 'min:1'],
            'hours_per_day' => ['required', 'numeric', 'min:0.5', 'max:24'],
            'days_per_month' => ['required', 'integer', 'min:1', 'max:31'],
            'discount_pct' => ['nullable', 'numeric', 'min:0', 'max:90'],
        ];
    }

    public function execute(array $input): array
    {
        $hourly = self::GPUS[$input['gpu_model']]['hourly'];
        $discount = 1 - ((float) ($input['discount_pct'] ?? 0) / 100);
        $effHourly = $hourly * $discount * (int) $input['gpu_count'];
        $monthly = $effHourly * (float) $input['hours_per_day'] * (int) $input['days_per_month'];

        return [
            'effective_hourly_cluster' => round($effHourly, 2),
            'monthly_cost' => round($monthly, 2),
            'annual_cost' => round($monthly * 12, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Cluster Hourly Rate', 'value' => DecimalMath::formatCurrency($result['effective_hourly_cluster'], 'USD').'/hr', 'accent' => 'body'],
                ['label' => 'Monthly GPU Cost', 'value' => DecimalMath::formatCurrency($result['monthly_cost'], 'USD'), 'accent' => 'primary'],
                ['label' => 'Annual Projection', 'value' => DecimalMath::formatCurrency($result['annual_cost'], 'USD'), 'accent' => 'warning'],
            ],
        ];
    }
}
