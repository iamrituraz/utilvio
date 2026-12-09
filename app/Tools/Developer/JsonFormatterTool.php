<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class JsonFormatterTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'json-formatter';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'JSON Formatter & Validator',
            'short_description' => 'Validate, prettify, minify, and sort JSON keys with depth, key count, and syntax diagnostics.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'braces',
            'is_popular' => true,
            'is_sensitive_dev_tool' => true,
            'supports_client_processing' => true,
            'methodology' => 'Validates RFC 8259 JSON syntax using native PHP json_decode with JSON_THROW_ON_ERROR, measures structural depth and node count, and formats output with configurable indentation or recursive key sorting.',
            'example_input' => [
                'json_input' => '{"service":"Every Days Tool","free":true,"limits":{"pdf_guest":5,"pdf_user":15},"tags":["php","laravel","livewire"]}',
                'mode' => 'pretty_2',
                'sort_keys' => true,
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'json_input', 'label' => 'JSON Input', 'type' => 'textarea', 'rows' => 8, 'default' => '{"hello":"world","count":42}', 'col' => 12, 'required' => true],
            ['name' => 'mode', 'label' => 'Format Mode', 'type' => 'select', 'options' => ['pretty_2' => 'Pretty Print (2 Spaces)', 'pretty_4' => 'Pretty Print (4 Spaces)', 'minify' => 'Minify (Compact)'], 'default' => 'pretty_2', 'col' => 6],
            ['name' => 'sort_keys', 'label' => 'Sort Object Keys Alphabetically', 'type' => 'checkbox', 'default' => false, 'col' => 6, 'help' => 'Recursively sort keys Aâ€“Z'],
        ];
    }

    protected function rules(): array
    {
        return [
            'json_input' => ['required', 'string', 'max:1000000'],
            'mode' => ['required', 'in:pretty_2,pretty_4,minify'],
            'sort_keys' => ['nullable', 'boolean'],
        ];
    }

    public function execute(array $input): array
    {
        $raw = $input['json_input'];

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return [
                'valid' => false,
                'error' => $e->getMessage(),
                'input_bytes' => strlen($raw),
                'output_bytes' => 0,
                'depth' => 0,
                'node_count' => 0,
                'formatted_json' => '',
            ];
        }

        if (! empty($input['sort_keys']) && is_array($decoded)) {
            $decoded = $this->sortRecursive($decoded);
        }

        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
        $formatted = match ($input['mode']) {
            'minify' => json_encode($decoded, $flags),
            'pretty_4' => json_encode($decoded, $flags | JSON_PRETTY_PRINT),
            default => $this->twoSpaceIndent(json_encode($decoded, $flags | JSON_PRETTY_PRINT)),
        };

        return [
            'valid' => true,
            'error' => null,
            'input_bytes' => strlen($raw),
            'output_bytes' => strlen((string) $formatted),
            'depth' => $this->measureDepth($decoded),
            'node_count' => $this->countNodes($decoded),
            'formatted_json' => $formatted,
        ];
    }

    public function formatOutput(array $result): array
    {
        if (! $result['valid']) {
            return [
                'summary' => [
                    ['label' => 'Validation Status', 'value' => 'Invalid JSON', 'accent' => 'danger'],
                    ['label' => 'Input Size', 'value' => number_format($result['input_bytes']).' bytes', 'accent' => 'body'],
                ],
                'warnings' => ['Syntax Error: '.$result['error']],
            ];
        }

        return [
            'summary' => [
                ['label' => 'Validation Status', 'value' => 'Valid JSON', 'accent' => 'success'],
                ['label' => 'Total Nodes', 'value' => number_format($result['node_count']), 'accent' => 'primary'],
                ['label' => 'Max Depth', 'value' => (string) $result['depth'], 'accent' => 'body'],
                ['label' => 'Output Size', 'value' => number_format($result['output_bytes']).' bytes', 'accent' => 'body'],
            ],
            'code_output' => [
                'label' => 'Formatted JSON',
                'language' => 'json',
                'content' => $result['formatted_json'],
            ],
        ];
    }

    private function sortRecursive(array $data): array
    {
        if (! array_is_list($data)) {
            ksort($data);
        }

        foreach ($data as $k => $v) {
            if (is_array($v)) {
                $data[$k] = $this->sortRecursive($v);
            }
        }

        return $data;
    }

    private function twoSpaceIndent(string|false $json): string
    {
        if ($json === false) {
            return '';
        }

        return (string) preg_replace_callback('/^ +/m', fn ($m) => str_repeat(' ', intdiv(strlen($m[0]), 2)), $json);
    }

    private function measureDepth(mixed $node, int $current = 0): int
    {
        if (! is_array($node) || $node === []) {
            return $current;
        }

        $max = $current + 1;
        foreach ($node as $child) {
            if (is_array($child)) {
                $max = max($max, $this->measureDepth($child, $current + 1));
            }
        }

        return $max;
    }

    private function countNodes(mixed $node): int
    {
        if (! is_array($node)) {
            return 1;
        }

        $count = count($node);
        foreach ($node as $child) {
            if (is_array($child)) {
                $count += $this->countNodes($child);
            }
        }

        return $count;
    }
}
