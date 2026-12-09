<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;
use Illuminate\Validation\Rule;

class CsvGeneratorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'csv-generator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'CSV Generator & JSON-to-CSV Converter',
            'short_description' => 'Convert JSON arrays into RFC-4180 compliant CSV files with custom delimiters and header options.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'file-spreadsheet',
            'is_sensitive_dev_tool' => true,
            'methodology' => 'Flattens an array of JSON objects, extracts the union of all column keys, and escapes fields using PHP fputcsv RFC-4180 quoting rules.',
            'example_input' => [
                'json_array' => '[{"id":1,"name":"Ada Lovelace","role":"Mathematician"},{"id":2,"name":"Grace Hopper","role":"Compiler Pioneer"}]',
                'delimiter' => ',',
                'include_header' => true,
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'json_array', 'label' => 'JSON Array of Objects', 'type' => 'textarea', 'rows' => 7, 'default' => '[{"name":"Alice","plan":"Free"},{"name":"Bob","plan":"Free"}]', 'col' => 12, 'required' => true],
            ['name' => 'delimiter', 'label' => 'Delimiter', 'type' => 'select', 'options' => [',' => 'Comma (,)', ';' => 'Semicolon (;)', 'tab' => 'Tab (\t)'], 'default' => ',', 'col' => 6],
            ['name' => 'include_header', 'label' => 'Include Header Row', 'type' => 'checkbox', 'default' => true, 'col' => 6, 'help' => 'Output column names on row 1'],
        ];
    }

    protected function rules(): array
    {
        return [
            'json_array' => ['required', 'string', 'max:1000000'],
            'delimiter' => ['required', Rule::in([',', ';', 'tab'])],
            'include_header' => ['nullable', 'boolean'],
        ];
    }

    public function execute(array $input): array
    {
        try {
            $rows = json_decode($input['json_array'], true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return ['valid' => false, 'error' => $e->getMessage(), 'csv' => '', 'row_count' => 0, 'headers' => []];
        }

        if (! is_array($rows) || $rows === []) {
            return ['valid' => false, 'error' => 'Input must be a non-empty JSON array of objects.', 'csv' => '', 'row_count' => 0, 'headers' => []];
        }

        $headers = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                foreach (array_keys($row) as $key) {
                    if (! in_array((string) $key, $headers, true)) {
                        $headers[] = (string) $key;
                    }
                }
            }
        }

        $delimiter = $input['delimiter'] === 'tab' ? "\t" : $input['delimiter'];
        $stream = fopen('php://temp', 'r+');
        if (! empty($input['include_header'])) {
            fputcsv($stream, $headers, $delimiter);
        }

        $tableRows = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $line = [];
            foreach ($headers as $h) {
                $val = $row[$h] ?? '';
                $line[] = is_scalar($val) || $val === null ? (string) $val : json_encode($val);
            }
            fputcsv($stream, $line, $delimiter);
            $tableRows[] = $line;
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return [
            'valid' => true,
            'error' => null,
            'headers' => $headers,
            'rows' => array_slice($tableRows, 0, 50),
            'row_count' => count($tableRows),
            'column_count' => count($headers),
            'csv' => trim($csv),
        ];
    }

    public function formatOutput(array $result): array
    {
        if (! $result['valid']) {
            return [
                'summary' => [['label' => 'Status', 'value' => 'Conversion Failed', 'accent' => 'danger']],
                'warnings' => [$result['error']],
            ];
        }

        return [
            'summary' => [
                ['label' => 'Rows Generated', 'value' => number_format($result['row_count']), 'accent' => 'success'],
                ['label' => 'Columns', 'value' => (string) $result['column_count'], 'accent' => 'primary'],
            ],
            'code_output' => [
                'label' => 'CSV Output',
                'language' => 'csv',
                'content' => $result['csv'],
            ],
            'table' => [
                'title' => 'Preview (up to 50 rows)',
                'headers' => $result['headers'],
                'rows' => $result['rows'],
            ],
        ];
    }
}
