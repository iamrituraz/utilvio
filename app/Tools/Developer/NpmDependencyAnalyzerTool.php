<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class NpmDependencyAnalyzerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'npm-dependency-analyzer';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'NPM Dependency Analyzer (Pure PHP)',
            'short_description' => 'Analyze package.json dependencies, version range risks (*, git URLs, file: links), and lifecycle scripts without requiring Node.js.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'package-search',
            'methodology' => 'Parses package.json purely in PHP (no Node.js or npm required), auditing dependency counts, unpinned ranges (* / latest), external git tarballs, and preinstall/postinstall lifecycle hooks.',
            'example_input' => [
                'package_json' => '{"name":"sample-client","version":"1.0.0","scripts":{"postinstall":"node setup.js"},"dependencies":{"axios":"^1.7.0","lodash":"*"},"devDependencies":{"vitest":"~2.1.0"}}',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'package_json', 'label' => 'package.json Contents', 'type' => 'textarea', 'rows' => 8, 'default' => '{"name":"example","dependencies":{"dayjs":"^1.11.0"}}', 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return ['package_json' => ['required', 'string', 'max:200000']];
    }

    public function execute(array $input): array
    {
        $pkg = json_decode($input['package_json'], true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($pkg)) {
            return ['valid' => false, 'error' => 'Invalid JSON: '.json_last_error_msg()];
        }

        $deps = is_array($pkg['dependencies'] ?? null) ? $pkg['dependencies'] : [];
        $devDeps = is_array($pkg['devDependencies'] ?? null) ? $pkg['devDependencies'] : [];
        $scripts = is_array($pkg['scripts'] ?? null) ? $pkg['scripts'] : [];

        $warnings = [];
        $rows = [];
        foreach (['prod' => $deps, 'dev' => $devDeps] as $scope => $list) {
            foreach ($list as $name => $ver) {
                $verStr = (string) $ver;
                $risk = 'Pinned/Range';
                if ($verStr === '*' || $verStr === 'latest') {
                    $risk = 'High (Unpinned)';
                    $warnings[] = "Package '{$name}' uses unpinned version '{$verStr}'.";
                } elseif (str_starts_with($verStr, 'git') || str_starts_with($verStr, 'http')) {
                    $risk = 'Review (External URL)';
                    $warnings[] = "Package '{$name}' resolves from an external URL/git repo.";
                }
                $rows[] = [$name, $verStr, strtoupper($scope), $risk];
            }
        }

        foreach (['preinstall', 'install', 'postinstall'] as $hook) {
            if (! empty($scripts[$hook])) {
                $warnings[] = "Lifecycle script '{$hook}' detected: {$scripts[$hook]}";
            }
        }

        return [
            'valid' => true,
            'name' => (string) ($pkg['name'] ?? 'unnamed'),
            'prod_count' => count($deps),
            'dev_count' => count($devDeps),
            'warnings' => $warnings,
            'rows' => $rows,
        ];
    }

    public function formatOutput(array $result): array
    {
        if (! $result['valid']) {
            return ['summary' => [['label' => 'Status', 'value' => 'Invalid JSON', 'accent' => 'danger']], 'warnings' => [$result['error']]];
        }

        return [
            'summary' => [
                ['label' => 'Package', 'value' => $result['name'], 'accent' => 'primary'],
                ['label' => 'Dependencies', 'value' => (string) $result['prod_count'], 'accent' => 'body'],
                ['label' => 'Dev Dependencies', 'value' => (string) $result['dev_count'], 'accent' => 'body'],
                ['label' => 'Audit Findings', 'value' => (string) count($result['warnings']), 'accent' => count($result['warnings']) > 0 ? 'warning' : 'success'],
            ],
            'warnings' => $result['warnings'],
            'table' => [
                'title' => 'Dependency Inventory',
                'headers' => ['Package', 'Version Spec', 'Scope', 'Risk'],
                'rows' => $result['rows'],
            ],
        ];
    }
}
