<?php

namespace App\Tools\Cloud;

use App\Tools\AbstractTool;

class KubernetesResourceCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'kubernetes-resource-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Kubernetes Cluster Resource Calculator',
            'short_description' => 'Size Kubernetes worker nodes from pod CPU/RAM requests, daemonset overhead, and node allocatable capacity.',
            'category' => 'cloud-finops',
            'tool_type' => 'cloud',
            'icon' => 'layers',
            'methodology' => 'Computes total pod CPU and memory requests, subtracts kubelet/OS & DaemonSet overhead per node (~10%), and solves max(CPU nodes, RAM nodes) for cluster sizing.',
            'example_input' => ['pods' => 45, 'cpu_millicores_pod' => 400, 'ram_mb_pod' => 768, 'node_vcpu' => 4, 'node_ram_gb' => 16],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'pods', 'label' => 'Total Workload Pods', 'type' => 'number', 'default' => 30, 'min' => 1, 'col' => 4, 'required' => true],
            ['name' => 'cpu_millicores_pod', 'label' => 'CPU Request / Pod (millicores)', 'type' => 'number', 'default' => 250, 'min' => 50, 'col' => 4, 'required' => true],
            ['name' => 'ram_mb_pod', 'label' => 'RAM Request / Pod (MB)', 'type' => 'number', 'default' => 512, 'min' => 64, 'col' => 4, 'required' => true],
            ['name' => 'node_vcpu', 'label' => 'Worker Node vCPUs', 'type' => 'number', 'default' => 4, 'min' => 1, 'col' => 6, 'required' => true],
            ['name' => 'node_ram_gb', 'label' => 'Worker Node RAM (GB)', 'type' => 'number', 'default' => 16, 'min' => 1, 'col' => 6, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'pods' => ['required', 'integer', 'min:1'],
            'cpu_millicores_pod' => ['required', 'integer', 'min:10'],
            'ram_mb_pod' => ['required', 'integer', 'min:16'],
            'node_vcpu' => ['required', 'integer', 'min:1'],
            'node_ram_gb' => ['required', 'integer', 'min:1'],
        ];
    }

    public function execute(array $input): array
    {
        $totalCpuCores = ((int) $input['pods'] * (int) $input['cpu_millicores_pod']) / 1000;
        $totalRamGb = ((int) $input['pods'] * (int) $input['ram_mb_pod']) / 1024;

        $allocCpuPerNode = (int) $input['node_vcpu'] * 0.90;
        $allocRamPerNode = (int) $input['node_ram_gb'] * 0.88;

        $nodesByCpu = (int) ceil($totalCpuCores / $allocCpuPerNode);
        $nodesByRam = (int) ceil($totalRamGb / $allocRamPerNode);
        $recommendedNodes = max(1, $nodesByCpu, $nodesByRam);

        return [
            'total_cpu_cores' => round($totalCpuCores, 2),
            'total_ram_gb' => round($totalRamGb, 2),
            'recommended_nodes' => $recommendedNodes,
            'bottleneck' => $nodesByRam > $nodesByCpu ? 'Memory (RAM)' : 'CPU',
            'cpu_utilization_pct' => round(($totalCpuCores / ($recommendedNodes * $allocCpuPerNode)) * 100, 1),
            'ram_utilization_pct' => round(($totalRamGb / ($recommendedNodes * $allocRamPerNode)) * 100, 1),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Recommended Worker Nodes', 'value' => (string) $result['recommended_nodes'].' nodes', 'accent' => 'primary'],
                ['label' => 'Total CPU Requested', 'value' => $result['total_cpu_cores'].' vCPU', 'accent' => 'body'],
                ['label' => 'Total RAM Requested', 'value' => $result['total_ram_gb'].' GB', 'accent' => 'body'],
                ['label' => 'Primary Bottleneck', 'value' => $result['bottleneck'], 'accent' => 'warning'],
            ],
        ];
    }
}
