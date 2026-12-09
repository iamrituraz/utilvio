<?php

namespace App\Tools\Cloud;

use App\Tools\AbstractTool;

class ServerCapacityCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'server-capacity-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Server Capacity & Worker Sizing Calculator',
            'short_description' => 'Estimate required PHP-FPM/app workers, vCPUs, RAM, and horizontal instances from peak RPS and response latency.',
            'category' => 'cloud-finops',
            'tool_type' => 'cloud',
            'icon' => 'server',
            'methodology' => 'Required Workers = ceil(Peak RPS × (Avg Response Time ms / 1000) × Safety Factor). Estimates RAM from worker footprint + OS reserve.',
            'example_input' => ['peak_rps' => 250, 'avg_response_ms' => 120, 'ram_per_worker_mb' => 64, 'safety_factor' => 1.5],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'peak_rps', 'label' => 'Peak Requests / Second', 'type' => 'number', 'default' => 150, 'min' => 1, 'col' => 3, 'required' => true],
            ['name' => 'avg_response_ms', 'label' => 'Avg Response Time (ms)', 'type' => 'number', 'default' => 100, 'min' => 1, 'col' => 3, 'required' => true],
            ['name' => 'ram_per_worker_mb', 'label' => 'RAM / Worker Process (MB)', 'type' => 'number', 'default' => 64, 'min' => 8, 'col' => 3],
            ['name' => 'safety_factor', 'label' => 'Headroom Multiplier', 'type' => 'number', 'default' => 1.5, 'min' => 1, 'max' => 5, 'step' => '0.1', 'col' => 3],
        ];
    }

    protected function rules(): array
    {
        return [
            'peak_rps' => ['required', 'numeric', 'min:1'],
            'avg_response_ms' => ['required', 'numeric', 'min:1'],
            'ram_per_worker_mb' => ['nullable', 'integer', 'min:8'],
            'safety_factor' => ['nullable', 'numeric', 'min:1', 'max:5'],
        ];
    }

    public function execute(array $input): array
    {
        $concurrency = (float) $input['peak_rps'] * ((float) $input['avg_response_ms'] / 1000);
        $workers = (int) ceil($concurrency * (float) ($input['safety_factor'] ?? 1.5));
        $vcpus = max(2, (int) ceil($workers / 8));
        $ramGb = round((($workers * (int) ($input['ram_per_worker_mb'] ?? 64)) + 1024) / 1024, 1);

        return [
            'active_concurrency' => round($concurrency, 1),
            'recommended_workers' => $workers,
            'recommended_vcpus' => $vcpus,
            'recommended_ram_gb' => $ramGb,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Concurrent Requests', 'value' => (string) $result['active_concurrency'], 'accent' => 'body'],
                ['label' => 'App Workers Needed', 'value' => (string) $result['recommended_workers'], 'accent' => 'primary'],
                ['label' => 'Recommended vCPUs', 'value' => $result['recommended_vcpus'].' vCPU', 'accent' => 'success'],
                ['label' => 'Recommended RAM', 'value' => $result['recommended_ram_gb'].' GB', 'accent' => 'success'],
            ],
        ];
    }
}
