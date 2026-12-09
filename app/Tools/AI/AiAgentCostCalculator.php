<?php

namespace App\Tools\AI;

use App\Services\CalculatorEngine\DecimalMath;
use App\Tools\AbstractTool;

class AiAgentCostCalculator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'ai-agent-cost-calculator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'AI Agent Cost & ROI Calculator',
            'short_description' => 'Estimate multi-step AI agent loop inference costs, tool-call overhead, and monthly net ROI vs manual labor.',
            'category' => 'ai-tools',
            'tool_type' => 'ai_tool',
            'icon' => 'bot',
            'is_featured' => true,
            'is_trending' => true,
            'methodology' => "Agent Run Cost = Steps × (1 + Retry%) × [(Avg Input Tokens / 1M × Input Rate) + (Avg Output Tokens / 1M × Output Rate)] + External Tool Cost.\nNet Monthly ROI = ((Monthly Labor Value Saved - Monthly Agent Cost) / Monthly Agent Cost) × 100%.",
            'example_input' => [
                'steps_per_run' => 6,
                'avg_input_tokens_step' => 3200,
                'avg_output_tokens_step' => 450,
                'input_rate_per_1m' => 2.50,
                'output_rate_per_1m' => 10.00,
                'retry_overhead_pct' => 10,
                'runs_per_month' => 5000,
                'minutes_saved_per_run' => 8,
                'hourly_labor_cost' => 35,
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'steps_per_run', 'label' => 'Reasoning / Tool Steps per Run', 'type' => 'number', 'default' => 5, 'min' => 1, 'max' => 100, 'step' => 1, 'col' => 4, 'required' => true],
            ['name' => 'avg_input_tokens_step', 'label' => 'Avg Input Tokens / Step', 'type' => 'number', 'default' => 2500, 'min' => 0, 'step' => 1, 'col' => 4, 'required' => true],
            ['name' => 'avg_output_tokens_step', 'label' => 'Avg Output Tokens / Step', 'type' => 'number', 'default' => 400, 'min' => 0, 'step' => 1, 'col' => 4, 'required' => true],
            ['name' => 'input_rate_per_1m', 'label' => 'Input Rate ($ / 1M tokens)', 'type' => 'number', 'default' => 0.15, 'min' => 0, 'step' => '0.001', 'col' => 4, 'required' => true],
            ['name' => 'output_rate_per_1m', 'label' => 'Output Rate ($ / 1M tokens)', 'type' => 'number', 'default' => 0.60, 'min' => 0, 'step' => '0.001', 'col' => 4, 'required' => true],
            ['name' => 'retry_overhead_pct', 'label' => 'Retry / Fallback Overhead (%)', 'type' => 'number', 'default' => 10, 'min' => 0, 'max' => 200, 'step' => 1, 'col' => 4],
            ['name' => 'runs_per_month', 'label' => 'Agent Runs / Month', 'type' => 'number', 'default' => 3000, 'min' => 0, 'step' => 1, 'col' => 4, 'required' => true],
            ['name' => 'minutes_saved_per_run', 'label' => 'Human Minutes Saved / Run', 'type' => 'number', 'default' => 6, 'min' => 0, 'step' => '0.5', 'col' => 4],
            ['name' => 'hourly_labor_cost', 'label' => 'Team Hourly Rate ($)', 'type' => 'number', 'default' => 30, 'min' => 0, 'step' => '0.5', 'col' => 4],
        ];
    }

    protected function rules(): array
    {
        return [
            'steps_per_run' => ['required', 'integer', 'min:1', 'max:500'],
            'avg_input_tokens_step' => ['required', 'numeric', 'min:0'],
            'avg_output_tokens_step' => ['required', 'numeric', 'min:0'],
            'input_rate_per_1m' => ['required', 'numeric', 'min:0'],
            'output_rate_per_1m' => ['required', 'numeric', 'min:0'],
            'retry_overhead_pct' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'runs_per_month' => ['required', 'numeric', 'min:0'],
            'minutes_saved_per_run' => ['nullable', 'numeric', 'min:0'],
            'hourly_labor_cost' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $steps = (float) $input['steps_per_run'];
        $retryFactor = 1 + ((float) ($input['retry_overhead_pct'] ?? 0) / 100);
        $effectiveSteps = $steps * $retryFactor;

        $inCostStep = ((float) $input['avg_input_tokens_step'] / 1_000_000) * (float) $input['input_rate_per_1m'];
        $outCostStep = ((float) $input['avg_output_tokens_step'] / 1_000_000) * (float) $input['output_rate_per_1m'];

        $costPerRun = ($inCostStep + $outCostStep) * $effectiveSteps;
        $monthlyCost = $costPerRun * (float) $input['runs_per_month'];
        $annualCost = $monthlyCost * 12;

        $hoursSavedMonthly = ((float) ($input['minutes_saved_per_run'] ?? 0) * (float) $input['runs_per_month']) / 60;
        $laborValueSaved = $hoursSavedMonthly * (float) ($input['hourly_labor_cost'] ?? 0);
        $netSavingsMonthly = $laborValueSaved - $monthlyCost;
        $roiPct = $monthlyCost > 0 ? ($netSavingsMonthly / $monthlyCost) * 100 : 0;

        return [
            'effective_steps' => round($effectiveSteps, 2),
            'cost_per_run' => round($costPerRun, 6),
            'monthly_cost' => round($monthlyCost, 2),
            'annual_cost' => round($annualCost, 2),
            'hours_saved_monthly' => round($hoursSavedMonthly, 1),
            'labor_value_saved' => round($laborValueSaved, 2),
            'net_savings_monthly' => round($netSavingsMonthly, 2),
            'roi_pct' => round($roiPct, 1),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Cost / Agent Run', 'value' => '$'.number_format($result['cost_per_run'], 4), 'accent' => 'primary'],
                ['label' => 'Monthly Agent Cost', 'value' => DecimalMath::formatCurrency($result['monthly_cost'], 'USD', 2), 'accent' => 'warning'],
                ['label' => 'Labor Value Saved / Mo', 'value' => DecimalMath::formatCurrency($result['labor_value_saved'], 'USD', 2), 'accent' => 'success'],
                ['label' => 'Net Savings / Mo', 'value' => DecimalMath::formatCurrency($result['net_savings_monthly'], 'USD', 2), 'accent' => $result['net_savings_monthly'] >= 0 ? 'success' : 'danger'],
                ['label' => 'Estimated ROI', 'value' => number_format($result['roi_pct'], 1).'%', 'accent' => 'primary'],
                ['label' => 'Hours Saved / Mo', 'value' => number_format($result['hours_saved_monthly'], 1).' hrs', 'accent' => 'body'],
            ],
            'table' => [
                'title' => 'Agent Economics Breakdown',
                'headers' => ['Metric', 'Value'],
                'rows' => [
                    ['Effective Steps per Run (incl. retries)', $result['effective_steps']],
                    ['Cost per Agent Run', '$'.number_format($result['cost_per_run'], 6)],
                    ['Annual Agent Cost', DecimalMath::formatCurrency($result['annual_cost'], 'USD', 2)],
                    ['Monthly Human Hours Saved', number_format($result['hours_saved_monthly'], 1).' hrs'],
                    ['Net Monthly Savings', DecimalMath::formatCurrency($result['net_savings_monthly'], 'USD', 2)],
                ],
            ],
            'chart' => [
                'type' => 'bar',
                'labels' => ['Monthly Agent Cost', 'Labor Value Saved', 'Net Monthly Savings'],
                'datasets' => [[
                    'label' => 'USD / Month',
                    'data' => [$result['monthly_cost'], $result['labor_value_saved'], $result['net_savings_monthly']],
                    'backgroundColor' => ['#f59e0b', '#16a34a', '#4f46e5'],
                    'borderRadius' => 6,
                ]],
            ],
        ];
    }
}
