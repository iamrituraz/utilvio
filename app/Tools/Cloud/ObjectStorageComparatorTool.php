<?php

namespace App\Tools\Cloud;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class ObjectStorageComparatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'object-storage-comparator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'AWS S3 vs Cloudflare R2 vs Bunny vs Backblaze B2 Comparator',
            'short_description' => 'Compare monthly storage, egress bandwidth, and request costs across AWS S3, Cloudflare R2, Bunny Storage, and Backblaze B2.',
            'category' => 'cloud-finops',
            'tool_type' => 'cloud',
            'icon' => 'hard-drive',
            'is_featured' => true,
            'is_trending' => true,
            'methodology' => 'Models published reference object-storage pricing: AWS S3 ($0.023/GB storage + $0.09/GB egress), Cloudflare R2 ($0.015/GB storage + $0 egress), Backblaze B2 ($0.006/GB storage + $0.01/GB after 3x free egress), Bunny ($0.01/GB storage + $0.01/GB egress).',
            'example_input' => ['storage_gb' => 2000, 'egress_gb' => 10000, 'class_a_millions' => 2, 'class_b_millions' => 20],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'storage_gb', 'label' => 'Stored Data (GB)', 'type' => 'number', 'default' => 1000, 'min' => 0, 'col' => 3, 'required' => true],
            ['name' => 'egress_gb', 'label' => 'Monthly Egress (GB)', 'type' => 'number', 'default' => 5000, 'min' => 0, 'col' => 3, 'required' => true],
            ['name' => 'class_a_millions', 'label' => 'Write / List Ops (Millions)', 'type' => 'number', 'default' => 1, 'min' => 0, 'step' => '0.1', 'col' => 3],
            ['name' => 'class_b_millions', 'label' => 'Read / GET Ops (Millions)', 'type' => 'number', 'default' => 10, 'min' => 0, 'step' => '0.5', 'col' => 3],
        ];
    }

    protected function rules(): array
    {
        return [
            'storage_gb' => ['required', 'numeric', 'min:0'],
            'egress_gb' => ['required', 'numeric', 'min:0'],
            'class_a_millions' => ['nullable', 'numeric', 'min:0'],
            'class_b_millions' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $gb = (float) $input['storage_gb'];
        $egress = (float) $input['egress_gb'];
        $opsA = (float) ($input['class_a_millions'] ?? 0);
        $opsB = (float) ($input['class_b_millions'] ?? 0);

        $s3 = ($gb * 0.023) + (max(0, $egress - 100) * 0.09) + ($opsA * 5.0) + ($opsB * 0.40);
        $r2 = (max(0, $gb - 10) * 0.015) + 0 + (max(0, $opsA - 1) * 4.50) + (max(0, $opsB - 10) * 0.36);
        $b2 = (max(0, $gb - 10) * 0.006) + (max(0, $egress - ($gb * 3)) * 0.01) + ($opsB * 0.40);
        $bunny = ($gb * 0.01) + ($egress * 0.01);

        $rows = [
            ['provider' => 'AWS S3 Standard', 'storage' => round($gb * 0.023, 2), 'egress' => round(max(0, $egress - 100) * 0.09, 2), 'total' => round($s3, 2)],
            ['provider' => 'Cloudflare R2', 'storage' => round(max(0, $gb - 10) * 0.015, 2), 'egress' => 0.0, 'total' => round($r2, 2)],
            ['provider' => 'Backblaze B2', 'storage' => round(max(0, $gb - 10) * 0.006, 2), 'egress' => round(max(0, $egress - ($gb * 3)) * 0.01, 2), 'total' => round($b2, 2)],
            ['provider' => 'Bunny Storage + CDN', 'storage' => round($gb * 0.01, 2), 'egress' => round($egress * 0.01, 2), 'total' => round($bunny, 2)],
        ];

        usort($rows, fn ($a, $b) => $a['total'] <=> $b['total']);

        return ['cheapest' => $rows[0], 'providers' => $rows];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Lowest Total / Month', 'value' => $result['cheapest']['provider'].' ('.DecimalMath::formatCurrency($result['cheapest']['total'], 'USD').')', 'accent' => 'success'],
                ['label' => 'Providers Compared', 'value' => '4 Providers', 'accent' => 'primary'],
            ],
            'table' => [
                'title' => 'Monthly Cloud Storage Cost Breakdown',
                'headers' => ['Provider', 'Storage Cost', 'Egress Cost', 'Est. Total / Mo'],
                'rows' => array_map(fn ($r) => [
                    $r['provider'],
                    DecimalMath::formatCurrency($r['storage'], 'USD'),
                    DecimalMath::formatCurrency($r['egress'], 'USD'),
                    DecimalMath::formatCurrency($r['total'], 'USD'),
                ], $result['providers']),
            ],
            'chart' => [
                'type' => 'bar',
                'labels' => array_map(fn ($r) => $r['provider'], $result['providers']),
                'datasets' => [[
                    'label' => 'Estimated Monthly Cost ($)',
                    'data' => array_map(fn ($r) => $r['total'], $result['providers']),
                    'backgroundColor' => ['#16a34a', '#2563eb', '#4f46e5', '#f59e0b'],
                    'borderRadius' => 6,
                ]],
            ],
        ];
    }
}
