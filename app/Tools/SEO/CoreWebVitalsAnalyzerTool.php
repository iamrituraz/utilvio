<?php

namespace App\Tools\SEO;

use App\Tools\AbstractTool;

class CoreWebVitalsAnalyzerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'core-web-vitals-analyzer';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Core Web Vitals Analyzer',
            'short_description' => 'Benchmark LCP, INP, CLS, FCP, and TTFB against Google Core Web Vitals thresholds with prioritized fixes.',
            'category' => 'seo-tools',
            'tool_type' => 'seo',
            'icon' => 'activity',
            'methodology' => 'Applies official Google Core Web Vitals thresholds: LCP <= 2.5s (Good), INP <= 200ms (Good), CLS <= 0.1 (Good), FCP <= 1.8s, TTFB <= 800ms.',
            'example_input' => ['lcp_sec' => 2.1, 'inp_ms' => 160, 'cls' => 0.05, 'fcp_sec' => 1.4, 'ttfb_ms' => 420],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'lcp_sec', 'label' => 'LCP (Largest Contentful Paint, sec)', 'type' => 'number', 'default' => 2.2, 'min' => 0, 'step' => '0.1', 'col' => 4, 'required' => true],
            ['name' => 'inp_ms', 'label' => 'INP (Interaction to Next Paint, ms)', 'type' => 'number', 'default' => 150, 'min' => 0, 'step' => 10, 'col' => 4, 'required' => true],
            ['name' => 'cls', 'label' => 'CLS (Cumulative Layout Shift)', 'type' => 'number', 'default' => 0.05, 'min' => 0, 'step' => '0.01', 'col' => 4, 'required' => true],
            ['name' => 'fcp_sec', 'label' => 'FCP (First Contentful Paint, sec)', 'type' => 'number', 'default' => 1.5, 'min' => 0, 'step' => '0.1', 'col' => 6],
            ['name' => 'ttfb_ms', 'label' => 'TTFB (Time to First Byte, ms)', 'type' => 'number', 'default' => 450, 'min' => 0, 'step' => 10, 'col' => 6],
        ];
    }

    protected function rules(): array
    {
        return [
            'lcp_sec' => ['required', 'numeric', 'min:0'],
            'inp_ms' => ['required', 'numeric', 'min:0'],
            'cls' => ['required', 'numeric', 'min:0'],
            'fcp_sec' => ['nullable', 'numeric', 'min:0'],
            'ttfb_ms' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $grade = fn ($val, $good, $poor) => $val <= $good ? 'Good' : ($val <= $poor ? 'Needs Improvement' : 'Poor');

        $lcpStatus = $grade((float) $input['lcp_sec'], 2.5, 4.0);
        $inpStatus = $grade((float) $input['inp_ms'], 200, 500);
        $clsStatus = $grade((float) $input['cls'], 0.1, 0.25);
        $fcpStatus = $grade((float) ($input['fcp_sec'] ?? 1.5), 1.8, 3.0);
        $ttfbStatus = $grade((float) ($input['ttfb_ms'] ?? 450), 800, 1800);

        $passedCore = $lcpStatus === 'Good' && $inpStatus === 'Good' && $clsStatus === 'Good';

        return [
            'passed_cwv' => $passedCore,
            'metrics' => [
                ['LCP', $input['lcp_sec'].' s', '<= 2.5 s', $lcpStatus],
                ['INP', $input['inp_ms'].' ms', '<= 200 ms', $inpStatus],
                ['CLS', (string) $input['cls'], '<= 0.10', $clsStatus],
                ['FCP', ($input['fcp_sec'] ?? 1.5).' s', '<= 1.8 s', $fcpStatus],
                ['TTFB', ($input['ttfb_ms'] ?? 450).' ms', '<= 800 ms', $ttfbStatus],
            ],
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Core Web Vitals Assessment', 'value' => $result['passed_cwv'] ? 'Passed (All Good)' : 'Optimization Needed', 'accent' => $result['passed_cwv'] ? 'success' : 'warning'],
                ['label' => 'LCP Status', 'value' => $result['metrics'][0][3], 'accent' => $result['metrics'][0][3] === 'Good' ? 'success' : 'warning'],
                ['label' => 'INP Status', 'value' => $result['metrics'][1][3], 'accent' => $result['metrics'][1][3] === 'Good' ? 'success' : 'warning'],
                ['label' => 'CLS Status', 'value' => $result['metrics'][2][3], 'accent' => $result['metrics'][2][3] === 'Good' ? 'success' : 'warning'],
            ],
            'table' => [
                'title' => 'Web Vitals Threshold Evaluation',
                'headers' => ['Metric', 'Observed', 'Good Threshold', 'Status'],
                'rows' => $result['metrics'],
            ],
        ];
    }
}
