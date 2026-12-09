<?php

namespace App\Tools\Cloud;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class CdnBandwidthCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'cdn-bandwidth-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'CDN Bandwidth & Cache Offload Calculator',
            'short_description' => 'Estimate monthly CDN transfer TB, origin bandwidth saved by cache hit ratio, and blended CDN vs origin egress spend.',
            'category' => 'cloud-finops',
            'tool_type' => 'cloud',
            'icon' => 'zap',
            'methodology' => 'Total CDN GB = (Monthly Pageviews × Avg Page Weight MB) / 1,024. Origin GB = Total CDN GB × (1 - Cache Hit Ratio).',
            'example_input' => ['monthly_pageviews' => 2500000, 'avg_page_mb' => 1.8, 'cache_hit_pct' => 88, 'cdn_rate_per_gb' => 0.02, 'origin_rate_per_gb' => 0.09],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'monthly_pageviews', 'label' => 'Monthly Pageviews', 'type' => 'number', 'default' => 1000000, 'min' => 0, 'col' => 4, 'required' => true],
            ['name' => 'avg_page_mb', 'label' => 'Avg Page Weight (MB)', 'type' => 'number', 'default' => 1.5, 'min' => 0.01, 'step' => '0.1', 'col' => 4, 'required' => true],
            ['name' => 'cache_hit_pct', 'label' => 'CDN Cache Hit Ratio (%)', 'type' => 'number', 'default' => 85, 'min' => 0, 'max' => 100, 'col' => 4],
            ['name' => 'cdn_rate_per_gb', 'label' => 'CDN Rate ($ / GB)', 'type' => 'number', 'default' => 0.02, 'min' => 0, 'step' => '0.005', 'col' => 6],
            ['name' => 'origin_rate_per_gb', 'label' => 'Origin Egress Rate ($ / GB)', 'type' => 'number', 'default' => 0.09, 'min' => 0, 'step' => '0.005', 'col' => 6],
        ];
    }

    protected function rules(): array
    {
        return [
            'monthly_pageviews' => ['required', 'numeric', 'min:0'],
            'avg_page_mb' => ['required', 'numeric', 'min:0'],
            'cache_hit_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'cdn_rate_per_gb' => ['required', 'numeric', 'min:0'],
            'origin_rate_per_gb' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $totalGb = ((float) $input['monthly_pageviews'] * (float) $input['avg_page_mb']) / 1024;
        $hit = (float) $input['cache_hit_pct'] / 100;
        $originGb = $totalGb * (1 - $hit);
        $cdnCost = ($totalGb * (float) $input['cdn_rate_per_gb']) + ($originGb * (float) $input['origin_rate_per_gb']);
        $withoutCdnCost = $totalGb * (float) $input['origin_rate_per_gb'];

        return [
            'total_gb' => round($totalGb, 1),
            'origin_gb' => round($originGb, 1),
            'monthly_cost' => round($cdnCost, 2),
            'monthly_savings' => round(max(0, $withoutCdnCost - $cdnCost), 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Total Edge Traffic', 'value' => number_format($result['total_gb'], 1).' GB', 'accent' => 'primary'],
                ['label' => 'Origin Traffic After Offload', 'value' => number_format($result['origin_gb'], 1).' GB', 'accent' => 'body'],
                ['label' => 'Blended Monthly Cost', 'value' => DecimalMath::formatCurrency($result['monthly_cost'], 'USD'), 'accent' => 'primary'],
                ['label' => 'Est. Origin Egress Saved', 'value' => DecimalMath::formatCurrency($result['monthly_savings'], 'USD'), 'accent' => 'success'],
            ],
        ];
    }
}
