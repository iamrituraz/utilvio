<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class EnvLinterTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'env-linter';
    }

    public function getMetadata(): array
    {
        return [
            'name' => '.env & Configuration File Linter',
            'short_description' => 'Audit .env files for syntax issues, duplicate keys, unquoted spaces, and generate safe redacted .env.example files.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'file-cog',
            'is_sensitive_dev_tool' => true,
            'methodology' => 'Parses dotenv line by line to detect duplicate keys, lowercase keys, unquoted whitespace, invalid assignment syntax, and security hygiene issues (like APP_DEBUG=true). Generates a safe .env.example with sensitive values stripped.',
            'example_input' => [
                'env_content' => "APP_NAME=MyApp Name\nAPP_ENV=production\nAPP_DEBUG=true\nDB_PASSWORD=secret123\nDB_PASSWORD=override",
                'generate_example' => true,
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'env_content', 'label' => '.env Contents (never logged)', 'type' => 'textarea', 'rows' => 8, 'default' => "APP_NAME=Every Days Tool\nAPP_ENV=local\nAPP_DEBUG=true", 'col' => 12, 'required' => true],
            ['name' => 'generate_example', 'label' => 'Generate Redacted .env.example', 'type' => 'checkbox', 'default' => true, 'col' => 12, 'help' => 'Strip secret values for safe Git commits'],
        ];
    }

    protected function rules(): array
    {
        return [
            'env_content' => ['required', 'string', 'max:200000'],
            'generate_example' => ['nullable', 'boolean'],
        ];
    }

    public function execute(array $input): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $input['env_content']) ?: [];
        $seenKeys = [];
        $issues = [];
        $exampleLines = [];
        $keyCount = 0;

        foreach ($lines as $idx => $rawLine) {
            $lineNo = $idx + 1;
            $trimmed = trim($rawLine);

            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                $exampleLines[] = $rawLine;

                continue;
            }

            if (! str_contains($trimmed, '=')) {
                $issues[] = ['line' => $lineNo, 'severity' => 'error', 'message' => 'Missing "=" assignment operator.'];

                continue;
            }

            [$key, $val] = explode('=', $trimmed, 2);
            $key = trim($key);
            $valTrimmed = trim($val);
            $keyCount++;

            if (! preg_match('/^[A-Z0-9_]+$/', $key)) {
                $issues[] = ['line' => $lineNo, 'severity' => 'warning', 'message' => "Key '{$key}' should use UPPER_SNAKE_CASE."];
            }

            if (isset($seenKeys[$key])) {
                $issues[] = ['line' => $lineNo, 'severity' => 'error', 'message' => "Duplicate key '{$key}' (first defined on line {$seenKeys[$key]})."];
            }
            $seenKeys[$key] = $lineNo;

            $isQuoted = (str_starts_with($valTrimmed, '"') && str_ends_with($valTrimmed, '"'))
                || (str_starts_with($valTrimmed, "'") && str_ends_with($valTrimmed, "'"));

            if (! $isQuoted && preg_match('/\s/', $valTrimmed)) {
                $issues[] = ['line' => $lineNo, 'severity' => 'error', 'message' => "Value for '{$key}' contains spaces and must be quoted."];
            }

            if ($key === 'APP_DEBUG' && strtolower($valTrimmed) === 'true') {
                $issues[] = ['line' => $lineNo, 'severity' => 'warning', 'message' => 'APP_DEBUG=true must be false in production environments.'];
            }

            $isSensitiveKey = (bool) preg_match('/(KEY|SECRET|PASSWORD|TOKEN|PASS|AUTH|PRIVATE)/i', $key);
            $exampleLines[] = $isSensitiveKey ? "{$key}=" : "{$key}={$valTrimmed}";
        }

        return [
            'key_count' => $keyCount,
            'issue_count' => count($issues),
            'error_count' => count(array_filter($issues, fn ($i) => $i['severity'] === 'error')),
            'issues' => $issues,
            'example_template' => ! empty($input['generate_example']) ? implode("\n", $exampleLines) : '',
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Keys Parsed', 'value' => (string) $result['key_count'], 'accent' => 'primary'],
                ['label' => 'Errors', 'value' => (string) $result['error_count'], 'accent' => $result['error_count'] > 0 ? 'danger' : 'success'],
                ['label' => 'Total Findings', 'value' => (string) $result['issue_count'], 'accent' => $result['issue_count'] > 0 ? 'warning' : 'success'],
            ],
            'table' => [
                'title' => 'Lint Diagnostics',
                'headers' => ['Line', 'Severity', 'Message'],
                'rows' => $result['issues'] !== []
                    ? array_map(fn ($i) => [$i['line'], strtoupper($i['severity']), $i['message']], $result['issues'])
                    : [['â€”', 'PASS', 'No syntax or hygiene issues detected.']],
            ],
            'code_output' => $result['example_template'] !== '' ? [
                'label' => 'Sanitized .env.example',
                'language' => 'ini',
                'content' => $result['example_template'],
            ] : null,
            'notes' => [
                'Raw .env contents are never logged or persisted on the server.',
            ],
        ];
    }
}
