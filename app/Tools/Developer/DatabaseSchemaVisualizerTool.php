<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class DatabaseSchemaVisualizerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'database-schema-visualizer';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Database Schema Visualizer',
            'short_description' => 'Parse SQL CREATE TABLE DDL statements into a structured entity-relationship breakdown and Mermaid erDiagram.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'git-fork',
            'methodology' => 'Extracts table names, column definitions, primary keys, and FOREIGN KEY ... REFERENCES relationships from SQL DDL and emits clean Mermaid erDiagram code.',
            'example_input' => [
                'sql_ddl' => "CREATE TABLE users (\n  id BIGINT PRIMARY KEY,\n  email VARCHAR(160) NOT NULL\n);\nCREATE TABLE saved_calculations (\n  id BIGINT PRIMARY KEY,\n  user_id BIGINT NOT NULL,\n  title VARCHAR(180),\n  FOREIGN KEY (user_id) REFERENCES users(id)\n);",
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'sql_ddl', 'label' => 'SQL CREATE TABLE DDL', 'type' => 'textarea', 'rows' => 8, 'default' => "CREATE TABLE categories (\n  id INT PRIMARY KEY,\n  name VARCHAR(100)\n);\nCREATE TABLE tools (\n  id INT PRIMARY KEY,\n  category_id INT,\n  FOREIGN KEY (category_id) REFERENCES categories(id)\n);", 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return ['sql_ddl' => ['required', 'string', 'max:200000']];
    }

    public function execute(array $input): array
    {
        preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([a-zA-Z0-9_]+)`?\s*\((.*?)\)\s*;/is', $input['sql_ddl'], $matches, PREG_SET_ORDER);

        $tables = [];
        $mermaid = ['erDiagram'];
        $relationsCount = 0;

        foreach ($matches as $m) {
            $tableName = $m[1];
            $body = $m[2];
            $lines = preg_split('/,(?![^()]*\))/', $body) ?: [];
            $cols = [];

            $mermaid[] = "    {$tableName} {";
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                if (preg_match('/FOREIGN\s+KEY\s*\(`?([a-zA-Z0-9_]+)`?\)\s+REFERENCES\s+`?([a-zA-Z0-9_]+)`?\s*\(`?([a-zA-Z0-9_]+)`?\)/i', $line, $fk)) {
                    $mermaid[] = "    {$fk[2]} ||--o{ {$tableName} : \"{$fk[1]}\"";
                    $relationsCount++;

                    continue;
                }
                if (preg_match('/^(PRIMARY|UNIQUE|KEY|INDEX|CONSTRAINT)\b/i', $line)) {
                    continue;
                }
                if (preg_match('/^`?([a-zA-Z0-9_]+)`?\s+([a-zA-Z0-9_]+)/', $line, $colMatch)) {
                    $cols[] = [$tableName, $colMatch[1], strtoupper($colMatch[2]), str_contains(strtoupper($line), 'PRIMARY KEY') ? 'PK' : ''];
                    $mermaid[] = '        '.strtolower($colMatch[2])." {$colMatch[1]}";
                }
            }
            $mermaid[] = '    }';
            $tables[] = ['name' => $tableName, 'columns' => $cols];
        }

        return [
            'table_count' => count($tables),
            'relation_count' => $relationsCount,
            'columns' => array_merge(...array_map(fn ($t) => $t['columns'], $tables ?: [['columns' => []]])),
            'mermaid' => implode("\n", $mermaid),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Tables Parsed', 'value' => (string) $result['table_count'], 'accent' => 'primary'],
                ['label' => 'Foreign Keys', 'value' => (string) $result['relation_count'], 'accent' => 'success'],
                ['label' => 'Columns', 'value' => (string) count($result['columns']), 'accent' => 'body'],
            ],
            'code_output' => [
                'label' => 'Mermaid ER Diagram Syntax',
                'language' => 'mermaid',
                'content' => $result['mermaid'],
            ],
            'table' => [
                'title' => 'Parsed Columns',
                'headers' => ['Table', 'Column', 'Type', 'Key'],
                'rows' => $result['columns'],
            ],
        ];
    }
}
