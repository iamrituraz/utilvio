<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class SitemapRobotsTesterTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'sitemap-robots-tester';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Sitemap & Robots.txt Tester',
            'short_description' => 'Test robots.txt Allow/Disallow rules against any URL path and User-Agent, and validate XML sitemap URLs.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'bot',
            'methodology' => 'Evaluates robots.txt directives for the target User-Agent (or * wildcard) using longest-match precedence and extracts Sitemap directives.',
            'example_input' => [
                'robots_txt' => "User-agent: *\nDisallow: /admin\nDisallow: /dashboard\nAllow: /tools\nSitemap: https://everydaystool.com/sitemap.xml",
                'user_agent' => 'Googlebot',
                'test_path' => '/tools/gst-calculator',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'user_agent', 'label' => 'User-Agent', 'type' => 'text', 'default' => 'Googlebot', 'col' => 6, 'required' => true],
            ['name' => 'test_path', 'label' => 'URL Path to Test', 'type' => 'text', 'default' => '/admin/users', 'col' => 6, 'required' => true],
            ['name' => 'robots_txt', 'label' => 'robots.txt Content', 'type' => 'textarea', 'rows' => 6, 'default' => "User-agent: *\nDisallow: /admin\nAllow: /", 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'user_agent' => ['required', 'string', 'max:100'],
            'test_path' => ['required', 'string', 'max:500'],
            'robots_txt' => ['required', 'string', 'max:100000'],
        ];
    }

    public function execute(array $input): array
    {
        $ua = strtolower(trim($input['user_agent']));
        $path = '/'.ltrim(trim($input['test_path']), '/');

        $rulesByAgent = [];
        $sitemaps = [];
        $currentAgents = [];

        foreach (preg_split('/\r\n|\r|\n/', $input['robots_txt']) ?: [] as $line) {
            $line = trim(preg_replace('/#.*$/', '', $line) ?? '');
            if ($line === '' || ! str_contains($line, ':')) {
                continue;
            }
            [$dir, $val] = explode(':', $line, 2);
            $dir = strtolower(trim($dir));
            $val = trim($val);

            if ($dir === 'user-agent') {
                $currentAgents = [strtolower($val)];
            } elseif ($dir === 'sitemap') {
                $sitemaps[] = $val;
            } elseif (in_array($dir, ['allow', 'disallow'], true)) {
                foreach ($currentAgents ?: ['*'] as $ag) {
                    $rulesByAgent[$ag][] = ['type' => $dir, 'pattern' => $val];
                }
            }
        }

        $activeRules = $rulesByAgent[$ua] ?? $rulesByAgent['*'] ?? [];
        $bestMatch = null;
        foreach ($activeRules as $rule) {
            if ($rule['pattern'] === '') {
                continue;
            }
            if (str_starts_with($path, $rule['pattern'])) {
                if (! $bestMatch || strlen($rule['pattern']) >= strlen($bestMatch['pattern'])) {
                    $bestMatch = $rule;
                }
            }
        }

        $allowed = ! $bestMatch || $bestMatch['type'] === 'allow';

        return [
            'allowed' => $allowed,
            'matched_rule' => $bestMatch ? strtoupper($bestMatch['type']).': '.$bestMatch['pattern'] : 'Default Allow (No blocking rule)',
            'sitemaps' => $sitemaps,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Crawl Verdict', 'value' => $result['allowed'] ? 'Allowed' : 'Blocked (Disallow)', 'accent' => $result['allowed'] ? 'success' : 'danger'],
                ['label' => 'Winning Rule', 'value' => $result['matched_rule'], 'accent' => 'primary'],
                ['label' => 'Sitemaps Declared', 'value' => (string) count($result['sitemaps']), 'accent' => 'body'],
            ],
            'notes' => $result['sitemaps'] !== [] ? ['Sitemaps: '.implode(', ', $result['sitemaps'])] : [],
        ];
    }
}
