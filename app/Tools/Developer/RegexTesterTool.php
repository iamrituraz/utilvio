<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class RegexTesterTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'regex-tester';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Regex-to-English & Test Case Generator',
            'short_description' => 'Test PCRE regular expressions against sample text, extract capture groups, and translate regex tokens into plain English.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'regex',
            'is_popular' => true,
            'is_sensitive_dev_tool' => true,
            'methodology' => 'Evaluates patterns with PHP preg_match_all using safe error handling and tokenizes regex metacharacters into readable English explanations.',
            'example_input' => [
                'pattern' => '(?P<user>[a-zA-Z0-9._%+-]+)@(?P<domain>[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})',
                'flags' => 'i',
                'test_text' => 'Contact support@everydaystool.com or admin@example.com for help.',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'pattern', 'label' => 'Regex Pattern (without delimiters)', 'type' => 'text', 'default' => '\b[A-Z]{2,}-\d+\b', 'col' => 8, 'required' => true],
            ['name' => 'flags', 'label' => 'Flags', 'type' => 'select', 'options' => ['' => 'None', 'i' => 'i (Case-insensitive)', 'm' => 'm (Multiline)', 'im' => 'im (Insensitive + Multiline)', 'u' => 'u (UTF-8)'], 'default' => 'i', 'col' => 4],
            ['name' => 'test_text', 'label' => 'Test Input String', 'type' => 'textarea', 'rows' => 6, 'default' => 'Ticket TF-104 and BUG-22 are open.', 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'pattern' => ['required', 'string', 'max:2000'],
            'flags' => ['nullable', 'in:,i,m,im,u,iu'],
            'test_text' => ['required', 'string', 'max:100000'],
        ];
    }

    public function execute(array $input): array
    {
        $pattern = $input['pattern'];
        $escaped = str_replace('/', '\/', $pattern);
        $delimited = '/'.$escaped.'/'.($input['flags'] ?? '');

        $matches = [];
        $error = null;

        set_error_handler(function ($severity, $message) use (&$error) {
            $error = $message;

            return true;
        });

        $count = @preg_match_all($delimited, $input['test_text'], $matches, PREG_SET_ORDER);
        restore_error_handler();

        if ($count === false || $error !== null) {
            return ['valid' => false, 'error' => $error ?: 'Invalid regular expression syntax.', 'match_count' => 0, 'matches' => [], 'explanations' => []];
        }

        $matchRows = [];
        foreach (array_slice($matches, 0, 50) as $idx => $m) {
            $groups = array_slice($m, 1);
            $matchRows[] = [
                'index' => $idx + 1,
                'full_match' => $m[0] ?? '',
                'groups' => $groups !== [] ? json_encode($groups, JSON_UNESCAPED_SLASHES) : 'None',
            ];
        }

        return [
            'valid' => true,
            'delimited' => $delimited,
            'match_count' => (int) $count,
            'matches' => $matchRows,
            'explanations' => $this->explainRegex($pattern),
        ];
    }

    public function formatOutput(array $result): array
    {
        if (! $result['valid']) {
            return [
                'summary' => [['label' => 'Regex Status', 'value' => 'Invalid Pattern', 'accent' => 'danger']],
                'warnings' => [$result['error']],
            ];
        }

        return [
            'summary' => [
                ['label' => 'Regex Status', 'value' => 'Valid PCRE', 'accent' => 'success'],
                ['label' => 'Total Matches', 'value' => number_format($result['match_count']), 'accent' => 'primary'],
                ['label' => 'Compiled', 'value' => $result['delimited'], 'accent' => 'body'],
            ],
            'table' => [
                'title' => 'Matched Results (up to 50)',
                'headers' => ['#', 'Full Match', 'Capture Groups'],
                'rows' => $result['matches'] !== []
                    ? array_map(fn ($r) => [$r['index'], $r['full_match'], $r['groups']], $result['matches'])
                    : [['â€”', 'No matches found', 'â€”']],
            ],
            'notes' => $result['explanations'],
        ];
    }

    private function explainRegex(string $pattern): array
    {
        $dictionary = [
            '^' => '^ : Matches start of string/line',
            '$' => '$ : Matches end of string/line',
            '\d' => '\d : Matches any digit (0â€“9)',
            '\w' => '\w : Matches word characters (letters, digits, underscore)',
            '\s' => '\s : Matches whitespace (space, tab, newline)',
            '\b' => '\b : Word boundary anchor',
            '+' => '+ : One or more of the preceding token',
            '*' => '* : Zero or more of the preceding token',
            '?' => '? : Zero or one (optional) or lazy quantifier',
            '(?P<' => '(?P<name>...) : Named capture group',
        ];

        $notes = [];
        foreach ($dictionary as $token => $desc) {
            if (str_contains($pattern, $token)) {
                $notes[] = $desc;
            }
        }

        return $notes ?: ['Literal character matching with standard PCRE rules.'];
    }
}
