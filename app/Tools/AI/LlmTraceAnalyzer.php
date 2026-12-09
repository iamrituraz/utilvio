<?php

namespace App\Tools\AI;

use App\Tools\AbstractTool;

class LlmTraceAnalyzer extends AbstractTool
{
    public function getSlug(): string
    {
        return 'llm-trace-analyzer';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'LLM Trace & Token Usage Analyzer',
            'short_description' => 'Analyze JSON/JSONL LLM observability traces for prompt/completion tokens, p95 latency, cache hit rate, and span cost.',
            'category' => 'ai-tools',
            'tool_type' => 'ai_tool',
            'icon' => 'activity',
            'is_sensitive_dev_tool' => true,
            'methodology' => 'Aggregates trace span JSON objects (prompt_tokens, completion_tokens, cached_tokens, latency_ms, status) to compute totals, p95 latency, and token efficiency.',
            'example_input' => [
                'traces_json' => '[{"span":"planner","prompt_tokens":1200,"completion_tokens":280,"cached_tokens":400,"latency_ms":640},{"span":"retriever","prompt_tokens":800,"completion_tokens":120,"cached_tokens":0,"latency_ms":310},{"span":"synthesizer","prompt_tokens":2400,"completion_tokens":520,"cached_tokens":1000,"latency_ms":1120}]',
                'input_rate_per_1m' => 2.50,
                'output_rate_per_1m' => 10.00,
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'traces_json', 'label' => 'Trace Spans (JSON array)', 'type' => 'textarea', 'rows' => 6, 'default' => '[{"span":"call_1","prompt_tokens":1000,"completion_tokens":300,"latency_ms":520}]', 'col' => 12, 'required' => true],
            ['name' => 'input_rate_per_1m', 'label' => 'Input Rate ($ / 1M)', 'type' => 'number', 'default' => 2.50, 'min' => 0, 'step' => '0.01', 'col' => 6],
            ['name' => 'output_rate_per_1m', 'label' => 'Output Rate ($ / 1M)', 'type' => 'number', 'default' => 10.00, 'min' => 0, 'step' => '0.01', 'col' => 6],
        ];
    }

    protected function rules(): array
    {
        return [
            'traces_json' => ['required', 'string', 'max:500000'],
            'input_rate_per_1m' => ['nullable', 'numeric', 'min:0'],
            'output_rate_per_1m' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $spans = json_decode($input['traces_json'], true);
        if (! is_array($spans) || $spans === []) {
            return ['valid' => false, 'error' => 'Provide a non-empty JSON array of span objects.'];
        }

        $totalIn = 0;
        $totalOut = 0;
        $totalCached = 0;
        $latencies = [];
        $rows = [];

        $inRate = (float) ($input['input_rate_per_1m'] ?? 0);
        $outRate = (float) ($input['output_rate_per_1m'] ?? 0);

        foreach ($spans as $idx => $s) {
            if (! is_array($s)) {
                continue;
            }
            $in = (int) ($s['prompt_tokens'] ?? $s['input_tokens'] ?? 0);
            $out = (int) ($s['completion_tokens'] ?? $s['output_tokens'] ?? 0);
            $cached = (int) ($s['cached_tokens'] ?? 0);
            $lat = (float) ($s['latency_ms'] ?? 0);
            $cost = (($in / 1_000_000) * $inRate) + (($out / 1_000_000) * $outRate);

            $totalIn += $in;
            $totalOut += $out;
            $totalCached += $cached;
            $latencies[] = $lat;

            $rows[] = [
                'span' => (string) ($s['span'] ?? $s['name'] ?? 'span_'.($idx + 1)),
                'in' => $in,
                'out' => $out,
                'cached' => $cached,
                'latency_ms' => $lat,
                'cost' => round($cost, 6),
            ];
        }

        sort($latencies);
        $p95Idx = $latencies !== [] ? (int) floor(0.95 * (count($latencies) - 1)) : 0;
        $p95 = $latencies[$p95Idx] ?? 0;
        $totalCost = array_sum(array_column($rows, 'cost'));

        return [
            'valid' => true,
            'span_count' => count($rows),
            'total_input_tokens' => $totalIn,
            'total_output_tokens' => $totalOut,
            'cache_hit_pct' => $totalIn > 0 ? round(($totalCached / $totalIn) * 100, 1) : 0.0,
            'total_latency_ms' => round(array_sum($latencies), 1),
            'p95_latency_ms' => round($p95, 1),
            'total_cost' => round($totalCost, 6),
            'rows' => $rows,
        ];
    }

    public function formatOutput(array $result): array
    {
        if (! $result['valid']) {
            return ['summary' => [['label' => 'Status', 'value' => 'Invalid Trace', 'accent' => 'danger']], 'warnings' => [$result['error']]];
        }

        return [
            'summary' => [
                ['label' => 'Spans Analyzed', 'value' => (string) $result['span_count'], 'accent' => 'primary'],
                ['label' => 'Total Tokens', 'value' => number_format($result['total_input_tokens'] + $result['total_output_tokens']), 'accent' => 'body'],
                ['label' => 'Cache Hit Rate', 'value' => $result['cache_hit_pct'].'%', 'accent' => 'success'],
                ['label' => 'p95 Latency', 'value' => $result['p95_latency_ms'].' ms', 'accent' => 'warning'],
                ['label' => 'Estimated Trace Cost', 'value' => '$'.number_format($result['total_cost'], 5), 'accent' => 'primary'],
            ],
            'table' => [
                'title' => 'Span Breakdown',
                'headers' => ['Span', 'Input Tokens', 'Output Tokens', 'Cached', 'Latency (ms)', 'Est. Cost'],
                'rows' => array_map(fn ($r) => [$r['span'], $r['in'], $r['out'], $r['cached'], $r['latency_ms'], '$'.number_format($r['cost'], 5)], $result['rows']),
            ],
        ];
    }
}
