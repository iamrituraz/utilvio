<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class SqlFormatterTool extends AbstractTool
{
    private const KEYWORDS = [
        'SELECT', 'FROM', 'WHERE', 'INNER JOIN', 'LEFT JOIN', 'RIGHT JOIN', 'JOIN',
        'ON', 'GROUP BY', 'HAVING', 'ORDER BY', 'LIMIT', 'OFFSET', 'INSERT INTO',
        'VALUES', 'UPDATE', 'SET', 'DELETE FROM', 'UNION ALL', 'UNION', 'AND', 'OR',
    ];

    public function getSlug(): string
    {
        return 'sql-formatter';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'SQL Query Formatter & Analyzer',
            'short_description' => 'Format or minify SQL queries, detect query types and tables, and flag SELECT * or missing WHERE safety hazards.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'database-zap',
            'is_sensitive_dev_tool' => true,
            'methodology' => 'Normalizes SQL whitespace, breaks major clauses onto aligned lines, extracts referenced table names, and performs static safety checks for SELECT * and unguarded UPDATE/DELETE statements.',
            'example_input' => [
                'sql' => 'select u.id, u.email, count(t.id) as runs from users u left join tool_usage_logs t on t.user_id = u.id where u.status = \'active\' group by u.id, u.email order by runs desc limit 20',
                'mode' => 'format',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'sql', 'label' => 'SQL Query', 'type' => 'textarea', 'rows' => 6, 'default' => 'select id, name from tools where status = "active" order by sort_order asc', 'col' => 12, 'required' => true],
            ['name' => 'mode', 'label' => 'Output Mode', 'type' => 'select', 'options' => ['format' => 'Pretty Format (Multi-line)', 'minify' => 'Minify (Single Line)'], 'default' => 'format', 'col' => 12],
        ];
    }

    protected function rules(): array
    {
        return [
            'sql' => ['required', 'string', 'max:200000'],
            'mode' => ['required', 'in:format,minify'],
        ];
    }

    public function execute(array $input): array
    {
        $raw = trim($input['sql']);
        $collapsed = (string) preg_replace('/\s+/', ' ', $raw);
        $upperHead = strtoupper(strtok($collapsed, ' ') ?: 'UNKNOWN');

        $warnings = [];
        if (preg_match('/\bSELECT\s+\*/i', $collapsed)) {
            $warnings[] = 'Avoid SELECT * in production queries; specify explicit columns to reduce I/O.';
        }
        if (in_array($upperHead, ['UPDATE', 'DELETE'], true) && ! preg_match('/\bWHERE\b/i', $collapsed)) {
            $warnings[] = "CRITICAL: {$upperHead} statement has no WHERE clause and would affect every row.";
        }

        preg_match_all('/\b(?:FROM|JOIN|UPDATE|INTO)\s+`?([a-zA-Z0-9_.]+)`?/i', $collapsed, $tableMatches);
        $tables = array_values(array_unique($tableMatches[1] ?? []));

        if ($input['mode'] === 'minify') {
            $formatted = $collapsed;
        } else {
            $formatted = $collapsed;
            foreach (self::KEYWORDS as $kw) {
                $pattern = '/\b'.str_replace(' ', '\s+', preg_quote($kw, '/')).'\b/i';
                $prefix = in_array($kw, ['AND', 'OR'], true) ? "\n  " : "\n";
                $formatted = (string) preg_replace($pattern, $prefix.$kw, $formatted);
            }
            $formatted = ltrim($formatted);
        }

        return [
            'query_type' => $upperHead,
            'tables' => $tables,
            'warnings' => $warnings,
            'formatted_sql' => $formatted,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Query Type', 'value' => $result['query_type'], 'accent' => 'primary'],
                ['label' => 'Tables Referenced', 'value' => (string) count($result['tables']), 'accent' => 'body'],
                ['label' => 'Safety Warnings', 'value' => (string) count($result['warnings']), 'accent' => count($result['warnings']) > 0 ? 'warning' : 'success'],
            ],
            'warnings' => $result['warnings'],
            'code_output' => [
                'label' => 'Formatted SQL',
                'language' => 'sql',
                'content' => $result['formatted_sql'],
            ],
            'notes' => $result['tables'] !== [] ? ['Detected tables: '.implode(', ', $result['tables'])] : [],
        ];
    }
}
