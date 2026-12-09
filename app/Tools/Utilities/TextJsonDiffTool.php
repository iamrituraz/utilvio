<?php

namespace App\Tools\Utilities;

use App\Tools\AbstractTool;

class TextJsonDiffTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'text-json-diff-tool';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Text Diff & Structural JSON Diff Tool',
            'short_description' => 'Compare two text snippets line-by-line or compute deep structural JSON key diffs (added, removed, and modified paths).',
            'category' => 'productivity-utilities',
            'tool_type' => 'utility',
            'icon' => 'git-compare',
            'is_sensitive_dev_tool' => true,
            'methodology' => 'Supports line-by-line unified comparison for text and recursive key-path diffing for JSON objects.',
            'example_input' => [
                'mode' => 'json',
                'left' => '{"name":"Every Days Tool","version":1,"pricing":{"free":true}}',
                'right' => '{"name":"Every Days Tool","version":2,"pricing":{"free":true,"ads":true}}',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'mode', 'label' => 'Diff Mode', 'type' => 'select', 'options' => ['json' => 'Structural JSON Diff', 'text' => 'Line-by-Line Text Diff'], 'default' => 'json', 'col' => 12],
            ['name' => 'left', 'label' => 'Original (Left)', 'type' => 'textarea', 'rows' => 6, 'default' => '{"a":1,"b":2}', 'col' => 6, 'required' => true],
            ['name' => 'right', 'label' => 'Modified (Right)', 'type' => 'textarea', 'rows' => 6, 'default' => '{"a":1,"b":3,"c":4}', 'col' => 6, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'mode' => ['required', 'in:json,text'],
            'left' => ['required', 'string', 'max:200000'],
            'right' => ['required', 'string', 'max:200000'],
        ];
    }

    public function execute(array $input): array
    {
        if ($input['mode'] === 'json') {
            $a = json_decode($input['left'], true);
            $b = json_decode($input['right'], true);
            if (! is_array($a) || ! is_array($b)) {
                return ['valid' => false, 'error' => 'Both inputs must be valid JSON objects/arrays in JSON Diff mode.'];
            }
            $diffs = [];
            $this->diffArrays($a, $b, '', $diffs);

            return ['valid' => true, 'mode' => 'JSON', 'changes' => count($diffs), 'rows' => $diffs];
        }

        $leftLines = preg_split('/\r\n|\r|\n/', $input['left']) ?: [];
        $rightLines = preg_split('/\r\n|\r|\n/', $input['right']) ?: [];
        $max = max(count($leftLines), count($rightLines));
        $diffs = [];
        for ($i = 0; $i < $max; $i++) {
            $l = $leftLines[$i] ?? null;
            $r = $rightLines[$i] ?? null;
            if ($l !== $r) {
                $diffs[] = ['Line '.($i + 1), $l === null ? 'ADDED' : ($r === null ? 'REMOVED' : 'MODIFIED'), (string) $l, (string) $r];
            }
        }

        return ['valid' => true, 'mode' => 'TEXT', 'changes' => count($diffs), 'rows' => $diffs];
    }

    public function formatOutput(array $result): array
    {
        if (! $result['valid']) {
            return ['summary' => [['label' => 'Status', 'value' => 'Diff Error', 'accent' => 'danger']], 'warnings' => [$result['error']]];
        }

        return [
            'summary' => [
                ['label' => 'Diff Mode', 'value' => $result['mode'], 'accent' => 'primary'],
                ['label' => 'Differences Found', 'value' => (string) $result['changes'], 'accent' => $result['changes'] === 0 ? 'success' : 'warning'],
            ],
            'table' => [
                'title' => 'Diff Report',
                'headers' => ['Path / Line', 'Change', 'Original', 'Modified'],
                'rows' => $result['rows'] !== [] ? $result['rows'] : [['â€”', 'IDENTICAL', 'No differences', 'No differences']],
            ],
        ];
    }

    private function diffArrays(array $a, array $b, string $prefix, array &$diffs): void
    {
        $keys = array_unique(array_merge(array_keys($a), array_keys($b)));
        foreach ($keys as $k) {
            $path = $prefix === '' ? (string) $k : "{$prefix}.{$k}";
            if (! array_key_exists($k, $a)) {
                $diffs[] = [$path, 'ADDED', 'â€”', json_encode($b[$k])];
            } elseif (! array_key_exists($k, $b)) {
                $diffs[] = [$path, 'REMOVED', json_encode($a[$k]), 'â€”'];
            } elseif (is_array($a[$k]) && is_array($b[$k])) {
                $this->diffArrays($a[$k], $b[$k], $path, $diffs);
            } elseif ($a[$k] !== $b[$k]) {
                $diffs[] = [$path, 'MODIFIED', json_encode($a[$k]), json_encode($b[$k])];
            }
        }
    }
}
