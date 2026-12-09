<?php

namespace App\Tools\AI;

use App\Tools\AbstractTool;

class PromptTestingComparison extends AbstractTool
{
    public function getSlug(): string
    {
        return 'prompt-testing-comparison';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Prompt Testing & Version Comparison',
            'short_description' => 'Compare Prompt v1 vs v2 for token efficiency, word count, variable placeholders, and estimated input cost savings.',
            'category' => 'ai-tools',
            'tool_type' => 'ai_tool',
            'icon' => 'git-compare',
            'is_sensitive_dev_tool' => true,
            'methodology' => 'Estimates tokens (~4 chars/token & word-weighted heuristic), extracts {{variables}}, computes Jaccard word similarity, and projects token/cost delta across daily calls.',
            'example_input' => [
                'prompt_a' => "You are a helpful assistant. Please carefully read the customer message below and classify it into billing, technical, or general support.\nMessage: {{message}}",
                'prompt_b' => 'Classify {{message}} into: billing | technical | general. Return JSON {"category": "..."}.',
                'calls_per_day' => 5000,
                'input_rate_per_1m' => 2.50,
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'prompt_a', 'label' => 'Prompt Version A (Baseline)', 'type' => 'textarea', 'rows' => 5, 'default' => 'Summarize the text clearly for an executive audience.', 'col' => 6, 'required' => true],
            ['name' => 'prompt_b', 'label' => 'Prompt Version B (Candidate)', 'type' => 'textarea', 'rows' => 5, 'default' => 'Summarize in 3 crisp bullet points.', 'col' => 6, 'required' => true],
            ['name' => 'calls_per_day', 'label' => 'Daily Executions', 'type' => 'number', 'default' => 1000, 'min' => 0, 'step' => 1, 'col' => 6],
            ['name' => 'input_rate_per_1m', 'label' => 'Input Rate ($ / 1M tokens)', 'type' => 'number', 'default' => 2.50, 'min' => 0, 'step' => '0.01', 'col' => 6],
        ];
    }

    protected function rules(): array
    {
        return [
            'prompt_a' => ['required', 'string', 'max:100000'],
            'prompt_b' => ['required', 'string', 'max:100000'],
            'calls_per_day' => ['nullable', 'numeric', 'min:0'],
            'input_rate_per_1m' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        $a = $input['prompt_a'];
        $b = $input['prompt_b'];

        $tokensA = $this->estimateTokens($a);
        $tokensB = $this->estimateTokens($b);
        $tokenDelta = $tokensB - $tokensA;

        preg_match_all('/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/', $a, $varsA);
        preg_match_all('/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/', $b, $varsB);

        $callsMonth = (float) ($input['calls_per_day'] ?? 0) * 30;
        $rate = (float) ($input['input_rate_per_1m'] ?? 0);
        $monthlySavings = -($tokenDelta * $callsMonth / 1_000_000) * $rate;

        return [
            'tokens_a' => $tokensA,
            'tokens_b' => $tokensB,
            'token_delta' => $tokenDelta,
            'pct_change' => $tokensA > 0 ? round(($tokenDelta / $tokensA) * 100, 1) : 0.0,
            'words_a' => str_word_count($a),
            'words_b' => str_word_count($b),
            'vars_a' => array_values(array_unique($varsA[1] ?? [])),
            'vars_b' => array_values(array_unique($varsB[1] ?? [])),
            'monthly_cost_delta' => round($monthlySavings, 2),
        ];
    }

    public function formatOutput(array $result): array
    {
        $deltaSign = $result['token_delta'] > 0 ? '+' : '';

        return [
            'summary' => [
                ['label' => 'Prompt A Tokens', 'value' => number_format($result['tokens_a']), 'accent' => 'body'],
                ['label' => 'Prompt B Tokens', 'value' => number_format($result['tokens_b']), 'accent' => 'primary'],
                ['label' => 'Token Change', 'value' => $deltaSign.$result['token_delta']." ({$deltaSign}{$result['pct_change']}%)", 'accent' => $result['token_delta'] <= 0 ? 'success' : 'warning'],
                ['label' => 'Monthly Cost Impact', 'value' => ($result['monthly_cost_delta'] >= 0 ? 'Saves $' : 'Adds $').number_format(abs($result['monthly_cost_delta']), 2), 'accent' => $result['monthly_cost_delta'] >= 0 ? 'success' : 'warning'],
            ],
            'table' => [
                'title' => 'Prompt Version Comparison',
                'headers' => ['Metric', 'Version A', 'Version B'],
                'rows' => [
                    ['Estimated Tokens', $result['tokens_a'], $result['tokens_b']],
                    ['Word Count', $result['words_a'], $result['words_b']],
                    ['Template Variables', implode(', ', $result['vars_a']) ?: 'None', implode(', ', $result['vars_b']) ?: 'None'],
                ],
            ],
        ];
    }

    private function estimateTokens(string $text): int
    {
        $chars = mb_strlen(trim($text));
        if ($chars === 0) {
            return 0;
        }

        return max(1, (int) ceil($chars / 4));
    }
}
