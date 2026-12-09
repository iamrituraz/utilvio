<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class WebPerformanceBudgetCalculatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'web-performance-budget-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Web Performance Budget Calculator',
            'short_description' => 'Plan page weight budgets across HTML, CSS, JS, images, and fonts and estimate transfer time on 3G, 4G, and broadband.',
            'category' => 'developer-tools',
            'tool_type' => 'calculator',
            'icon' => 'gauge',
            'methodology' => 'Sums compressed transfer sizes (KB) across asset classes and divides total bits by realistic network throughput (Fast 3G 1.6 Mbps, 4G LTE 12 Mbps, Fiber 50 Mbps).',
            'example_input' => ['html_kb' => 25, 'css_kb' => 45, 'js_kb' => 110, 'images_kb' => 320, 'fonts_kb' => 60, 'target_budget_kb' => 600],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'html_kb', 'label' => 'HTML (KB)', 'type' => 'number', 'default' => 25, 'min' => 0, 'col' => 4, 'required' => true],
            ['name' => 'css_kb', 'label' => 'CSS (KB)', 'type' => 'number', 'default' => 40, 'min' => 0, 'col' => 4, 'required' => true],
            ['name' => 'js_kb', 'label' => 'JavaScript (KB)', 'type' => 'number', 'default' => 90, 'min' => 0, 'col' => 4, 'required' => true],
            ['name' => 'images_kb', 'label' => 'Images / Media (KB)', 'type' => 'number', 'default' => 280, 'min' => 0, 'col' => 4, 'required' => true],
            ['name' => 'fonts_kb', 'label' => 'Web Fonts (KB)', 'type' => 'number', 'default' => 50, 'min' => 0, 'col' => 4],
            ['name' => 'target_budget_kb', 'label' => 'Target Budget (KB)', 'type' => 'number', 'default' => 500, 'min' => 1, 'col' => 4],
        ];
    }

    protected function rules(): array
    {
        return [
            'html_kb' => ['required', 'numeric', 'min:0'],
            'css_kb' => ['required', 'numeric', 'min:0'],
            'js_kb' => ['required', 'numeric', 'min:0'],
            'images_kb' => ['required', 'numeric', 'min:0'],
            'fonts_kb' => ['nullable', 'numeric', 'min:0'],
            'target_budget_kb' => ['required', 'numeric', 'min:1'],
        ];
    }

    public function execute(array $input): array
    {
        $totalKb = (float) $input['html_kb'] + (float) $input['css_kb'] + (float) $input['js_kb'] + (float) $input['images_kb'] + (float) ($input['fonts_kb'] ?? 0);
        $bits = $totalKb * 8192;
        $budget = (float) $input['target_budget_kb'];

        return [
            'total_kb' => round($totalKb, 1),
            'budget_kb' => $budget,
            'within_budget' => $totalKb <= $budget,
            'fast_3g_sec' => round($bits / 1_600_000, 2),
            'lte_4g_sec' => round($bits / 12_000_000, 2),
            'fiber_sec' => round($bits / 50_000_000, 2),
            'breakdown' => [(float) $input['html_kb'], (float) $input['css_kb'], (float) $input['js_kb'], (float) $input['images_kb'], (float) ($input['fonts_kb'] ?? 0)],
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Total Page Weight', 'value' => $result['total_kb'].' KB', 'accent' => $result['within_budget'] ? 'success' : 'danger'],
                ['label' => 'Budget Status', 'value' => $result['within_budget'] ? 'Under Budget' : 'Over Budget', 'accent' => $result['within_budget'] ? 'success' : 'warning'],
                ['label' => 'Fast 3G Transfer', 'value' => $result['fast_3g_sec'].' s', 'accent' => 'primary'],
                ['label' => '4G LTE Transfer', 'value' => $result['lte_4g_sec'].' s', 'accent' => 'body'],
            ],
            'chart' => [
                'type' => 'doughnut',
                'labels' => ['HTML', 'CSS', 'JavaScript', 'Images', 'Fonts'],
                'datasets' => [['data' => $result['breakdown'], 'backgroundColor' => ['#4f46e5', '#2563eb', '#f59e0b', '#16a34a', '#64748b']]],
            ],
        ];
    }
}
