<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class YamlValidatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'yaml-validator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'YAML & TOML Validator',
            'short_description' => 'Validate YAML and TOML configuration syntax, detect tab or indentation errors, and convert cleanly to JSON.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'file-code-2',
            'is_sensitive_dev_tool' => true,
            'methodology' => 'Validates YAML indentation, key-value mappings, lists, and disallowed tabs, or TOML [table] headers and typed key-value pairs, then renders normalized JSON output.',
            'example_input' => [
                'format' => 'yaml',
                'content' => "service: Every Days Tool\nversion: 2\nfree_forever: true\nfeatures:\n  - calculators\n  - ai_tools\n  - dev_utilities",
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'format', 'label' => 'Input Format', 'type' => 'select', 'options' => ['yaml' => 'YAML', 'toml' => 'TOML'], 'default' => 'yaml', 'col' => 12],
            ['name' => 'content', 'label' => 'YAML / TOML Content', 'type' => 'textarea', 'rows' => 8, 'default' => "app:\n  name: Every Days Tool\n  free: true", 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'format' => ['required', 'in:yaml,toml'],
            'content' => ['required', 'string', 'max:200000'],
        ];
    }

    public function execute(array $input): array
    {
        try {
            $parsed = $input['format'] === 'toml'
                ? $this->parseToml($input['content'])
                : $this->parseYaml($input['content']);

            return [
                'valid' => true,
                'format' => strtoupper($input['format']),
                'error' => null,
                'json_output' => json_encode($parsed, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'top_keys' => is_array($parsed) ? count($parsed) : 0,
            ];
        } catch (\RuntimeException $e) {
            return [
                'valid' => false,
                'format' => strtoupper($input['format']),
                'error' => $e->getMessage(),
                'json_output' => '',
                'top_keys' => 0,
            ];
        }
    }

    public function formatOutput(array $result): array
    {
        if (! $result['valid']) {
            return [
                'summary' => [
                    ['label' => 'Format', 'value' => $result['format'], 'accent' => 'body'],
                    ['label' => 'Validation', 'value' => 'Invalid Syntax', 'accent' => 'danger'],
                ],
                'warnings' => [$result['error']],
            ];
        }

        return [
            'summary' => [
                ['label' => 'Format', 'value' => $result['format'], 'accent' => 'primary'],
                ['label' => 'Validation', 'value' => 'Valid Syntax', 'accent' => 'success'],
                ['label' => 'Top-Level Entries', 'value' => (string) $result['top_keys'], 'accent' => 'body'],
            ],
            'code_output' => [
                'label' => 'Converted JSON',
                'language' => 'json',
                'content' => $result['json_output'],
            ],
        ];
    }

    private function parseYaml(string $content): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $parsedLines = [];

        foreach ($lines as $idx => $raw) {
            $lineNo = $idx + 1;
            if (preg_match('/^\t+/', $raw)) {
                throw new \RuntimeException("Line {$lineNo}: Tabs are not allowed for YAML indentation. Use spaces.");
            }
            $trimmed = trim($raw);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || $trimmed === '---' || $trimmed === '...') {
                continue;
            }
            $indent = strlen($raw) - strlen(ltrim($raw, ' '));
            $parsedLines[] = ['line' => $lineNo, 'indent' => $indent, 'text' => $trimmed];
        }

        $cursor = 0;

        return $this->parseYamlBlock($parsedLines, $cursor, $parsedLines[0]['indent'] ?? 0);
    }

    private function parseYamlBlock(array $lines, int &$cursor, int $baseIndent): array
    {
        $result = [];
        $seenKeys = [];

        while ($cursor < count($lines)) {
            $current = $lines[$cursor];
            if ($current['indent'] < $baseIndent) {
                break;
            }
            if ($current['indent'] > $baseIndent) {
                throw new \RuntimeException("Line {$current['line']}: Unexpected indentation level.");
            }

            $text = $current['text'];
            if (str_starts_with($text, '- ')) {
                $val = trim(substr($text, 2));
                $cursor++;
                $result[] = $this->castScalar($val);

                continue;
            }

            if (! str_contains($text, ':')) {
                throw new \RuntimeException("Line {$current['line']}: Expected 'key: value' mapping.");
            }

            [$key, $rest] = explode(':', $text, 2);
            $key = trim($key, " \t\"'");
            $rest = trim($rest);

            if ($key === '') {
                throw new \RuntimeException("Line {$current['line']}: Empty key name.");
            }
            if (isset($seenKeys[$key])) {
                throw new \RuntimeException("Line {$current['line']}: Duplicate key '{$key}'.");
            }
            $seenKeys[$key] = true;
            $cursor++;

            if ($rest === '') {
                if ($cursor < count($lines) && $lines[$cursor]['indent'] > $baseIndent) {
                    $result[$key] = $this->parseYamlBlock($lines, $cursor, $lines[$cursor]['indent']);
                } else {
                    $result[$key] = null;
                }
            } else {
                $result[$key] = $this->castScalar($rest);
            }
        }

        return $result;
    }

    private function parseToml(string $content): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $root = [];
        $currentSection = null;

        foreach ($lines as $idx => $raw) {
            $lineNo = $idx + 1;
            $trimmed = trim($raw);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            if (preg_match('/^\[([a-zA-Z0-9_.-]+)\]$/', $trimmed, $m)) {
                $currentSection = $m[1];
                $root[$currentSection] ??= [];

                continue;
            }

            if (! str_contains($trimmed, '=')) {
                throw new \RuntimeException("Line {$lineNo}: Invalid TOML syntax, expected key = value or [section].");
            }

            [$key, $val] = explode('=', $trimmed, 2);
            $key = trim($key, " \t\"'");
            $val = trim($val);

            if ($key === '') {
                throw new \RuntimeException("Line {$lineNo}: Empty TOML key.");
            }

            $target = $currentSection ? $root[$currentSection] : $root;
            if (array_key_exists($key, $target)) {
                throw new \RuntimeException("Line {$lineNo}: Duplicate TOML key '{$key}'.");
            }

            $cast = $this->castScalar($val);
            if ($currentSection) {
                $root[$currentSection][$key] = $cast;
            } else {
                $root[$key] = $cast;
            }
        }

        return $root;
    }

    private function castScalar(string $value): mixed
    {
        if (in_array(strtolower($value), ['true', 'false'], true)) {
            return strtolower($value) === 'true';
        }
        if (in_array(strtolower($value), ['null', '~'], true)) {
            return null;
        }
        if (is_numeric($value)) {
            return str_contains($value, '.') ? (float) $value : (int) $value;
        }
        if (str_starts_with($value, '[') && str_ends_with($value, ']')) {
            $inner = trim(substr($value, 1, -1));
            if ($inner === '') {
                return [];
            }

            return array_map(fn ($item) => $this->castScalar(trim($item)), explode(',', $inner));
        }

        return trim($value, "\"'");
    }
}
