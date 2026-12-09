<?php

namespace App\Tools\Developer;

use App\Models\SiteSetting;
use App\Tools\AbstractTool;
use Illuminate\Support\Str;

class MockDataGeneratorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'mock-data-generator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'JSON / CSV / SQL Schema & Mock Data Generator',
            'short_description' => 'Generate realistic structured test datasets in JSON, CSV, or SQL INSERT formats with fair-use row limits.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'table-properties',
            'is_featured' => true,
            'is_resource_intensive' => true,
            'calculation_config' => ['fair_use_key' => 'mock_rows'],
            'methodology' => 'Generates deterministic-schema synthetic records using PHP Faker/CSPRNG without touching production databases. Free-first fair-use limits allow up to 500 rows/run for guests and 2,000 rows/run for registered free users.',
            'example_input' => [
                'table_name' => 'users',
                'fields' => "id:uuid\nfull_name:name\nemail:email\ncountry:country\nmonthly_spend:price\nis_active:boolean",
                'rows' => 10,
                'output_format' => 'json',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'table_name', 'label' => 'Table / Collection Name', 'type' => 'text', 'default' => 'customers', 'col' => 4, 'required' => true],
            ['name' => 'rows', 'label' => 'Row Count', 'type' => 'number', 'default' => 10, 'min' => 1, 'max' => 2000, 'step' => 1, 'col' => 4, 'required' => true],
            ['name' => 'output_format', 'label' => 'Output Format', 'type' => 'select', 'options' => ['json' => 'JSON Array', 'csv' => 'CSV (RFC-4180)', 'sql' => 'SQL INSERT Statements'], 'default' => 'json', 'col' => 4],
            ['name' => 'fields', 'label' => 'Schema Fields (one per line: field_name:type)', 'type' => 'textarea', 'rows' => 6, 'default' => "id:int\nname:name\nemail:email\ncreated_at:date\namount:price", 'col' => 12, 'required' => true, 'help' => 'Supported types: int, uuid, name, email, country, price, boolean, date, ipv4, slug'],
        ];
    }

    protected function rules(): array
    {
        try {
            $maxRows = auth()->check()
                ? (int) SiteSetting::getValue('mock_rows_user', 2000)
                : (int) SiteSetting::getValue('mock_rows_guest', 500);
        } catch (\Throwable) {
            $maxRows = auth()->check() ? 2000 : 500;
        }

        return [
            'table_name' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z_][a-zA-Z0-9_]*$/'],
            'rows' => ['required', 'integer', 'min:1', 'max:'.max(10, $maxRows)],
            'output_format' => ['required', 'in:json,csv,sql'],
            'fields' => ['required', 'string', 'max:5000'],
        ];
    }

    public function execute(array $input): array
    {
        $schema = $this->parseSchema($input['fields']);
        $faker = fake();
        $records = [];

        for ($i = 1; $i <= (int) $input['rows']; $i++) {
            $row = [];
            foreach ($schema as [$col, $type]) {
                $row[$col] = match ($type) {
                    'int' => $i,
                    'uuid' => (string) Str::uuid(),
                    'name' => $faker->name(),
                    'email' => $faker->safeEmail(),
                    'country' => $faker->countryCode(),
                    'price' => round($faker->randomFloat(2, 5, 500), 2),
                    'boolean' => $faker->boolean(),
                    'date' => $faker->dateTimeBetween('-1 year', 'now')->format('Y-m-d H:i:s'),
                    'ipv4' => $faker->ipv4(),
                    default => $faker->slug(2),
                };
            }
            $records[] = $row;
        }

        $format = $input['output_format'];
        $rendered = match ($format) {
            'csv' => $this->toCsv($records),
            'sql' => $this->toSql($input['table_name'], $records),
            default => json_encode($records, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        };

        return [
            'row_count' => count($records),
            'column_count' => count($schema),
            'format' => $format,
            'output' => $rendered,
            'preview' => array_slice($records, 0, 15),
        ];
    }

    public function formatOutput(array $result): array
    {
        $headers = ! empty($result['preview']) ? array_keys($result['preview'][0]) : [];
        $rows = array_map(fn ($r) => array_map(fn ($v) => is_bool($v) ? ($v ? 'true' : 'false') : (string) $v, array_values($r)), $result['preview']);

        return [
            'summary' => [
                ['label' => 'Rows Generated', 'value' => number_format($result['row_count']), 'accent' => 'success'],
                ['label' => 'Columns', 'value' => (string) $result['column_count'], 'accent' => 'primary'],
                ['label' => 'Format', 'value' => strtoupper($result['format']), 'accent' => 'body'],
            ],
            'code_output' => [
                'label' => 'Generated '.strtoupper($result['format']).' Dataset',
                'language' => $result['format'],
                'content' => $result['output'],
            ],
            'table' => [
                'title' => 'Sample Preview (first 15 rows)',
                'headers' => $headers,
                'rows' => $rows,
            ],
        ];
    }

    private function parseSchema(string $raw): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($raw)) ?: [];
        $parsed = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            [$col, $type] = array_pad(explode(':', $line, 2), 2, 'slug');
            $colClean = preg_replace('/[^a-zA-Z0-9_]/', '_', trim($col)) ?: 'col';
            $parsed[] = [$colClean, strtolower(trim($type))];
        }

        return $parsed ?: [['id', 'int'], ['name', 'name']];
    }

    private function toCsv(array $records): string
    {
        if ($records === []) {
            return '';
        }
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, array_keys($records[0]));
        foreach ($records as $row) {
            fputcsv($stream, array_map(fn ($v) => is_bool($v) ? ($v ? 'true' : 'false') : (string) $v, $row));
        }
        rewind($stream);
        $out = (string) stream_get_contents($stream);
        fclose($stream);

        return trim($out);
    }

    private function toSql(string $table, array $records): string
    {
        if ($records === []) {
            return '';
        }
        $cols = implode(', ', array_map(fn ($c) => "`{$c}`", array_keys($records[0])));
        $lines = [];
        foreach ($records as $row) {
            $vals = array_map(function ($v) {
                if (is_bool($v)) {
                    return $v ? '1' : '0';
                }
                if (is_int($v) || is_float($v)) {
                    return (string) $v;
                }

                return "'".str_replace("'", "''", (string) $v)."'";
            }, array_values($row));
            $lines[] = "INSERT INTO `{$table}` ({$cols}) VALUES (".implode(', ', $vals).');';
        }

        return implode("\n", $lines);
    }
}
