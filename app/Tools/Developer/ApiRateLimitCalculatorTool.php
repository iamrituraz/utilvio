<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class ApiRateLimitCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'api-rate-limit-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'API Rate Limit & Throughput Calculator',
            'short_description' => 'Convert between RPS, RPM, daily/monthly API volume, peak burst capacity, and concurrent worker connections via Little\'s Law.',
            'category' => 'developer-tools',
            'tool_type' => 'calculator',
            'icon' => 'gauge',
            'methodology' => "Sustained RPS = Daily Requests / 86,400.\nPeak RPS = Sustained RPS × Peak Multiplier.\nRequired Concurrent Workers (Little's Law) = Peak RPS × (Avg Latency ms / 1,000).",
            'example_input' => [
                'monthly_requests' => 30000000,
                'peak_multiplier' => 3.5,
                'avg_latency_ms' => 120,
                'burst_window_seconds' => 10,
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'monthly_requests', 'label' => 'Monthly API Requests', 'type' => 'number', 'default' => 10000000, 'min' => 0, 'step' => 1, 'col' => 6, 'required' => true],
            ['name' => 'peak_multiplier', 'label' => 'Peak-to-Average Multiplier', 'type' => 'number', 'default' => 3.0, 'min' => 1, 'max' => 100, 'step' => '0.1', 'col' => 6, 'required' => true],
            ['name' => 'avg_latency_ms', 'label' => 'Avg Response Latency (ms)', 'type' => 'number', 'default' => 150, 'min' => 1, 'max' => 60000, 'step' => 1, 'col' => 6, 'required' => true],
            ['name' => 'burst_window_seconds', 'label' => 'Token Bucket Burst Window (sec)', 'type' => 'number', 'default' => 10, 'min' => 1, 'max' => 3600, 'step' => 1, 'col' => 6],
        ];
    }

    protected function rules(): array
    {
        return [
            'monthly_requests' => ['required', 'numeric', 'min:0'],
            'peak_multiplier' => ['required', 'numeric', 'min:1', 'max:100'],
            'avg_latency_ms' => ['required', 'numeric', 'min:1', 'max:120000'],
            'burst_window_seconds' => ['nullable', 'integer', 'min:1', 'max:3600'],
        ];
    }

    public function execute(array $input): array
    {
        $monthly = (float) $input['monthly_requests'];
        $daily = $monthly / 30;
        $hourly = $daily / 24;
        $rpm = $hourly / 60;
        $sustainedRps = $daily / 86400;

        $peakRps = $sustainedRps * (float) $input['peak_multiplier'];
        $peakRpm = $peakRps * 60;
        $latencySec = (float) $input['avg_latency_ms'] / 1000;
        $concurrentConnections = $peakRps * $latencySec;
        $burstBucketSize = (int) ceil($peakRps * (int) ($input['burst_window_seconds'] ?? 10));

        return [
            'daily_requests' => round($daily, 0),
            'sustained_rps' => round($sustainedRps, 2),
            'sustained_rpm' => round($rpm, 1),
            'peak_rps' => round($peakRps, 2),
            'peak_rpm' => round($peakRpm, 1),
            'concurrent_workers' => round($concurrentConnections, 1),
            'burst_bucket_size' => $burstBucketSize,
        ];
    }

    public function formatOutput(array $result): array
    {
        $nginxRate = max(1, (int) ceil($result['peak_rps']));

        return [
            'summary' => [
                ['label' => 'Sustained RPS', 'value' => number_format($result['sustained_rps'], 2).' req/s', 'accent' => 'body'],
                ['label' => 'Peak RPS', 'value' => number_format($result['peak_rps'], 2).' req/s', 'accent' => 'primary'],
                ['label' => 'Peak RPM', 'value' => number_format($result['peak_rpm'], 1).' req/min', 'accent' => 'body'],
                ['label' => 'Concurrent Workers', 'value' => number_format($result['concurrent_workers'], 1), 'accent' => 'warning'],
                ['label' => 'Token Bucket Burst', 'value' => number_format($result['burst_bucket_size']).' tokens', 'accent' => 'success'],
            ],
            'code_output' => [
                'label' => 'Suggested Nginx Rate-Limit Directive',
                'language' => 'nginx',
                'content' => "limit_req_zone \$binary_remote_addr zone=api_limit:10m rate={$nginxRate}r/s;\nlimit_req zone=api_limit burst={$result['burst_bucket_size']} nodelay;",
            ],
        ];
    }
}
