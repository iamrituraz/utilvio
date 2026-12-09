<?php

namespace App\Tools\AI;

use App\Models\ProviderPricing;
use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AiApiCostCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'ai-api-cost-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'AI API Token & Inference Cost Estimator',
            'short_description' => 'Estimate LLM token costs across OpenAI, Anthropic, Google Gemini, and Groq with monthly and annual projections.',
            'category' => 'ai-tools',
            'tool_type' => 'ai_tool',
            'icon' => 'cpu',
            'is_featured' => true,
            'is_popular' => true,
            'methodology' => "Token Cost = (Input Tokens / 1,000,000 × Input Rate) + (Output Tokens / 1,000,000 × Output Rate).\nAll provider rates are sourced from official API pricing pages stored in the platform pricing table with effective and verification dates.",
            'example_input' => [
                'model_key' => 'OpenAI::gpt-4o-mini',
                'input_tokens_per_request' => 1500,
                'output_tokens_per_request' => 500,
                'requests_per_day' => 2000,
                'cached_input_pct' => 25,
                'days_per_month' => 30,
            ],
            'faqs' => [
                ['q' => 'How are tokens estimated?', 'a' => 'Roughly 1,000 English tokens equals 750 words. Enter your expected prompt + context tokens as input and completion tokens as output.'],
                ['q' => 'Does cached input reduce cost?', 'a' => 'When providers offer prompt caching (e.g. OpenAI/Anthropic), cached input tokens are billed at their discounted cached rate.'],
            ],
        ];
    }

    public function getInputSchema(): array
    {
        $options = $this->getPricingRows()->mapWithKeys(function ($row) {
            $key = $row->provider.'::'.$row->model_or_tier;

            return [$key => "{$row->provider} — {$row->model_or_tier} (\${$row->input_cost_per_unit} / \${$row->output_cost_per_unit} per 1M)"];
        })->toArray();

        return [
            ['name' => 'model_key', 'label' => 'Provider & Model', 'type' => 'select', 'options' => $options, 'default' => array_key_first($options), 'col' => 12, 'required' => true],
            ['name' => 'input_tokens_per_request', 'label' => 'Input Tokens / Request', 'type' => 'number', 'default' => 1500, 'min' => 0, 'step' => 1, 'col' => 6, 'required' => true],
            ['name' => 'output_tokens_per_request', 'label' => 'Output Tokens / Request', 'type' => 'number', 'default' => 500, 'min' => 0, 'step' => 1, 'col' => 6, 'required' => true],
            ['name' => 'requests_per_day', 'label' => 'Requests / Day', 'type' => 'number', 'default' => 1000, 'min' => 0, 'step' => 1, 'col' => 4, 'required' => true],
            ['name' => 'cached_input_pct', 'label' => 'Cached Input (%)', 'type' => 'number', 'default' => 0, 'min' => 0, 'max' => 100, 'step' => 1, 'col' => 4],
            ['name' => 'days_per_month', 'label' => 'Active Days / Month', 'type' => 'number', 'default' => 30, 'min' => 1, 'max' => 31, 'step' => 1, 'col' => 4],
        ];
    }

    protected function rules(): array
    {
        return [
            'model_key' => ['required', 'string'],
            'input_tokens_per_request' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'output_tokens_per_request' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'requests_per_day' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'cached_input_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'days_per_month' => ['nullable', 'integer', 'min:1', 'max:31'],
        ];
    }

    public function execute(array $input): array
    {
        $rows = $this->getPricingRows();
        [$provider, $model] = array_pad(explode('::', $input['model_key'], 2), 2, '');

        $selected = $rows->first(fn ($r) => $r->provider === $provider && $r->model_or_tier === $model) ?? $rows->first();

        $inTokens = (float) $input['input_tokens_per_request'];
        $outTokens = (float) $input['output_tokens_per_request'];
        $reqPerDay = (float) $input['requests_per_day'];
        $cachedPct = (float) ($input['cached_input_pct'] ?? 0) / 100;
        $daysPerMonth = (int) ($input['days_per_month'] ?? 30);

        $computeFor = function ($pricingRow) use ($inTokens, $outTokens, $reqPerDay, $cachedPct, $daysPerMonth) {
            $inRate = (string) $pricingRow->input_cost_per_unit;
            $outRate = (string) $pricingRow->output_cost_per_unit;
            $cachedRate = (string) ($pricingRow->metadata['cached_input'] ?? $inRate);

            $uncachedIn = $inTokens * (1 - $cachedPct);
            $cachedIn = $inTokens * $cachedPct;

            $inCostPerReq = DecimalMath::add(
                DecimalMath::mul(DecimalMath::div((string) $uncachedIn, '1000000', 10), $inRate, 10),
                DecimalMath::mul(DecimalMath::div((string) $cachedIn, '1000000', 10), $cachedRate, 10),
                10
            );
            $outCostPerReq = DecimalMath::mul(DecimalMath::div((string) $outTokens, '1000000', 10), $outRate, 10);

            $costPerReq = DecimalMath::add($inCostPerReq, $outCostPerReq, 10);
            $dailyCost = DecimalMath::mul($costPerReq, (string) $reqPerDay, 8);
            $monthlyCost = DecimalMath::mul($dailyCost, (string) $daysPerMonth, 6);
            $annualCost = DecimalMath::mul($monthlyCost, '12', 6);

            return [
                'provider' => $pricingRow->provider,
                'model' => $pricingRow->model_or_tier,
                'input_rate' => (float) $inRate,
                'output_rate' => (float) $outRate,
                'cost_per_request' => (float) $costPerReq,
                'daily_cost' => DecimalMath::round($dailyCost, 4),
                'monthly_cost' => DecimalMath::round($monthlyCost, 2),
                'annual_cost' => DecimalMath::round($annualCost, 2),
            ];
        };

        $primary = $computeFor($selected);
        $comparisons = $rows->map($computeFor)->sortBy('monthly_cost')->values()->all();

        $monthlyInputTokens = $inTokens * $reqPerDay * $daysPerMonth;
        $monthlyOutputTokens = $outTokens * $reqPerDay * $daysPerMonth;

        $effectiveDate = $selected->effective_date ? Carbon::parse($selected->effective_date) : null;
        $isStale = $effectiveDate ? $effectiveDate->lt(now()->subDays(60)) : true;

        return [
            'selected' => $primary,
            'monthly_input_tokens' => $monthlyInputTokens,
            'monthly_output_tokens' => $monthlyOutputTokens,
            'comparisons' => $comparisons,
            'pricing_source' => [
                'source_name' => $selected->source?->name ?? "{$selected->provider} Official Pricing",
                'source_url' => $selected->source?->source_url ?? '',
                'effective_date' => $effectiveDate?->toDateString() ?? 'Unknown',
                'verified_at' => $selected->verified_at ? Carbon::parse($selected->verified_at)->toDateString() : 'Unknown',
                'is_stale' => $isStale,
            ],
        ];
    }

    public function formatOutput(array $result): array
    {
        $sel = $result['selected'];
        $src = $result['pricing_source'];
        $warnings = [];
        if ($src['is_stale']) {
            $warnings[] = "Pricing data effective date ({$src['effective_date']}) is over 60 days old. Verify current rates on the provider's official pricing page.";
        }

        $topCompare = array_slice($result['comparisons'], 0, 8);

        return [
            'summary' => [
                ['label' => 'Cost / Request', 'value' => '$'.number_format($sel['cost_per_request'], 6), 'accent' => 'primary'],
                ['label' => 'Daily Cost', 'value' => DecimalMath::formatCurrency($sel['daily_cost'], 'USD', 2), 'accent' => 'body'],
                ['label' => 'Monthly Cost', 'value' => DecimalMath::formatCurrency($sel['monthly_cost'], 'USD', 2), 'accent' => 'success'],
                ['label' => 'Annual Projection', 'value' => DecimalMath::formatCurrency($sel['annual_cost'], 'USD', 2), 'accent' => 'primary'],
                ['label' => 'Monthly Input Tokens', 'value' => number_format($result['monthly_input_tokens']), 'accent' => 'body'],
                ['label' => 'Monthly Output Tokens', 'value' => number_format($result['monthly_output_tokens']), 'accent' => 'body'],
            ],
            'table' => [
                'title' => 'Cross-Model Monthly Cost Comparison',
                'headers' => ['Provider', 'Model', 'Input / 1M', 'Output / 1M', 'Monthly Cost', 'Annual Cost'],
                'rows' => array_map(fn ($r) => [
                    $r['provider'],
                    $r['model'],
                    '$'.number_format($r['input_rate'], 3),
                    '$'.number_format($r['output_rate'], 3),
                    DecimalMath::formatCurrency($r['monthly_cost'], 'USD', 2),
                    DecimalMath::formatCurrency($r['annual_cost'], 'USD', 2),
                ], $result['comparisons']),
            ],
            'chart' => [
                'type' => 'bar',
                'labels' => array_map(fn ($r) => $r['model'], $topCompare),
                'datasets' => [[
                    'label' => 'Monthly Cost (USD)',
                    'data' => array_map(fn ($r) => $r['monthly_cost'], $topCompare),
                    'backgroundColor' => '#4f46e5',
                    'borderRadius' => 6,
                ]],
            ],
            'warnings' => $warnings,
            'pricing_meta' => $src,
            'notes' => [
                "Selected model: {$sel['provider']} {$sel['model']} (\${$sel['input_rate']}/1M input, \${$sel['output_rate']}/1M output).",
            ],
        ];
    }

    protected function getPricingRows(): Collection
    {
        try {
            $rows = ProviderPricing::query()
                ->with('source')
                ->where('service_type', 'llm')
                ->where('is_current', true)
                ->get();

            if ($rows->isNotEmpty()) {
                return $rows;
            }
        } catch (\Throwable) {
            // Fallback for isolated unit tests without DB seed
        }

        return collect([
            (object) ['provider' => 'OpenAI', 'model_or_tier' => 'gpt-4o-mini', 'input_cost_per_unit' => 0.15, 'output_cost_per_unit' => 0.60, 'effective_date' => '2026-01-15', 'verified_at' => '2026-01-15', 'metadata' => ['cached_input' => 0.075], 'source' => null],
            (object) ['provider' => 'OpenAI', 'model_or_tier' => 'gpt-4o', 'input_cost_per_unit' => 2.50, 'output_cost_per_unit' => 10.00, 'effective_date' => '2026-01-15', 'verified_at' => '2026-01-15', 'metadata' => ['cached_input' => 1.25], 'source' => null],
            (object) ['provider' => 'Anthropic', 'model_or_tier' => 'claude-3-5-sonnet', 'input_cost_per_unit' => 3.00, 'output_cost_per_unit' => 15.00, 'effective_date' => '2026-01-15', 'verified_at' => '2026-01-15', 'metadata' => ['cached_input' => 0.30], 'source' => null],
            (object) ['provider' => 'Google Gemini', 'model_or_tier' => 'gemini-2.5-flash', 'input_cost_per_unit' => 0.15, 'output_cost_per_unit' => 0.60, 'effective_date' => '2026-01-15', 'verified_at' => '2026-01-15', 'metadata' => [], 'source' => null],
        ]);
    }
}
