<?php

namespace App\Tools\AI;

use App\Models\ProviderPricing;
use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class AiModelBenchmarkComparison extends AbstractTool
{
    public function getSlug(): string
    {
        return 'ai-model-benchmark-comparison';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'AI Model Benchmark & Comparison',
            'short_description' => 'Compare LLM providers by context window, input/output pricing per 1M tokens, and blended workload cost.',
            'category' => 'ai-tools',
            'tool_type' => 'ai_tool',
            'icon' => 'bar-chart-2',
            'is_popular' => true,
            'methodology' => 'Reads current LLM rates from provider_pricing, computes blended cost per 1M tokens for your input/output ratio, and ranks models by monthly spend.',
            'example_input' => ['monthly_input_millions' => 25, 'monthly_output_millions' => 8, 'provider_filter' => 'all'],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'monthly_input_millions', 'label' => 'Monthly Input Tokens (Millions)', 'type' => 'number', 'default' => 10, 'min' => 0, 'step' => '0.5', 'col' => 4, 'required' => true],
            ['name' => 'monthly_output_millions', 'label' => 'Monthly Output Tokens (Millions)', 'type' => 'number', 'default' => 3, 'min' => 0, 'step' => '0.5', 'col' => 4, 'required' => true],
            ['name' => 'provider_filter', 'label' => 'Provider Filter', 'type' => 'select', 'options' => ['all' => 'All Providers', 'OpenAI' => 'OpenAI', 'Anthropic' => 'Anthropic', 'Google Gemini' => 'Google Gemini', 'Groq' => 'Groq'], 'default' => 'all', 'col' => 4],
        ];
    }

    protected function rules(): array
    {
        return [
            'monthly_input_millions' => ['required', 'numeric', 'min:0'],
            'monthly_output_millions' => ['required', 'numeric', 'min:0'],
            'provider_filter' => ['required', 'string'],
        ];
    }

    public function execute(array $input): array
    {
        try {
            $rows = ProviderPricing::query()->where('service_type', 'llm')->where('is_current', true)->get();
        } catch (\Throwable) {
            $rows = collect();
        }

        if ($rows->isEmpty()) {
            $rows = collect([
                (object) ['provider' => 'OpenAI', 'model_or_tier' => 'gpt-4o-mini', 'input_cost_per_unit' => 0.15, 'output_cost_per_unit' => 0.60, 'metadata' => ['context_window' => 128000]],
                (object) ['provider' => 'OpenAI', 'model_or_tier' => 'gpt-4o', 'input_cost_per_unit' => 2.50, 'output_cost_per_unit' => 10.00, 'metadata' => ['context_window' => 128000]],
                (object) ['provider' => 'Anthropic', 'model_or_tier' => 'claude-3-5-sonnet', 'input_cost_per_unit' => 3.00, 'output_cost_per_unit' => 15.00, 'metadata' => ['context_window' => 200000]],
                (object) ['provider' => 'Google Gemini', 'model_or_tier' => 'gemini-2.5-flash', 'input_cost_per_unit' => 0.15, 'output_cost_per_unit' => 0.60, 'metadata' => ['context_window' => 1000000]],
            ]);
        }

        if ($input['provider_filter'] !== 'all') {
            $rows = $rows->where('provider', $input['provider_filter']);
        }

        $inM = (float) $input['monthly_input_millions'];
        $outM = (float) $input['monthly_output_millions'];

        $ranked = $rows->map(function ($r) use ($inM, $outM) {
            $inCost = $inM * (float) $r->input_cost_per_unit;
            $outCost = $outM * (float) $r->output_cost_per_unit;
            $total = round($inCost + $outCost, 2);

            return [
                'provider' => $r->provider,
                'model' => $r->model_or_tier,
                'context' => (int) ($r->metadata['context_window'] ?? 128000),
                'input_rate' => (float) $r->input_cost_per_unit,
                'output_rate' => (float) $r->output_cost_per_unit,
                'monthly_cost' => $total,
            ];
        })->sortBy('monthly_cost')->values()->all();

        return [
            'models_compared' => count($ranked),
            'cheapest' => $ranked[0] ?? null,
            'most_expensive' => $ranked !== [] ? $ranked[count($ranked) - 1] : null,
            'ranked' => $ranked,
        ];
    }

    public function formatOutput(array $result): array
    {
        $cheapest = $result['cheapest'];
        $expensive = $result['most_expensive'];

        return [
            'summary' => [
                ['label' => 'Models Compared', 'value' => (string) $result['models_compared'], 'accent' => 'primary'],
                ['label' => 'Lowest Monthly Cost', 'value' => $cheapest ? $cheapest['model'].' ('.DecimalMath::formatCurrency($cheapest['monthly_cost'], 'USD').')' : 'N/A', 'accent' => 'success'],
                ['label' => 'Highest Monthly Cost', 'value' => $expensive ? $expensive['model'].' ('.DecimalMath::formatCurrency($expensive['monthly_cost'], 'USD').')' : 'N/A', 'accent' => 'warning'],
            ],
            'table' => [
                'title' => 'Model Pricing & Context Window Comparison',
                'headers' => ['Provider', 'Model', 'Context Window', 'In / 1M', 'Out / 1M', 'Monthly Cost'],
                'rows' => array_map(fn ($r) => [
                    $r['provider'],
                    $r['model'],
                    number_format($r['context']).' tok',
                    '$'.number_format($r['input_rate'], 3),
                    '$'.number_format($r['output_rate'], 3),
                    DecimalMath::formatCurrency($r['monthly_cost'], 'USD'),
                ], $result['ranked']),
            ],
            'chart' => [
                'type' => 'bar',
                'labels' => array_map(fn ($r) => $r['model'], $result['ranked']),
                'datasets' => [[
                    'label' => 'Monthly Workload Cost (USD)',
                    'data' => array_map(fn ($r) => $r['monthly_cost'], $result['ranked']),
                    'backgroundColor' => '#4f46e5',
                    'borderRadius' => 6,
                ]],
            ],
        ];
    }
}
