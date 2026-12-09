<?php

namespace App\Tools\SEO;

use App\Tools\AbstractTool;

class CanonicalUrlCheckerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'canonical-url-checker';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Canonical URL Checker',
            'short_description' => 'Inspect HTML <link rel="canonical"> tags against page URLs for self-referencing alignment, HTTPS, and tracking query parameters.',
            'category' => 'seo-tools',
            'tool_type' => 'seo',
            'icon' => 'link',
            'methodology' => 'Extracts all <link rel="canonical"> declarations from HTML head markup, verifies uniqueness (at most 1 tag), HTTPS scheme, and compares against the inspected URL.',
            'example_input' => [
                'page_url' => 'https://everydaystool.com/tools/gst-calculator?utm_source=test',
                'html_head' => '<link rel="canonical" href="https://everydaystool.com/tools/gst-calculator">',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'page_url', 'label' => 'Inspected Page URL', 'type' => 'url', 'default' => 'https://example.com/page', 'col' => 12, 'required' => true],
            ['name' => 'html_head', 'label' => 'HTML <head> Snippet', 'type' => 'textarea', 'rows' => 5, 'default' => '<link rel="canonical" href="https://example.com/page">', 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'page_url' => ['required', 'url', 'max:500'],
            'html_head' => ['required', 'string', 'max:100000'],
        ];
    }

    public function execute(array $input): array
    {
        preg_match_all('/<link[^>]*rel=["\']canonical["\'][^>]*href=["\']([^"\']+)["\'][^>]*>/i', $input['html_head'], $m1);
        preg_match_all('/<link[^>]*href=["\']([^"\']+)["\'][^>]*rel=["\']canonical["\'][^>]*>/i', $input['html_head'], $m2);
        $canonicals = array_values(array_unique(array_merge($m1[1] ?? [], $m2[1] ?? [])));

        $warnings = [];
        if (count($canonicals) === 0) {
            $warnings[] = 'No <link rel="canonical"> tag found.';
        } elseif (count($canonicals) > 1) {
            $warnings[] = 'Multiple canonical tags detected; search engines may ignore conflicting signals.';
        }

        $primary = $canonicals[0] ?? null;
        if ($primary && ! str_starts_with($primary, 'https://')) {
            $warnings[] = 'Canonical URL should use HTTPS.';
        }
        if ($primary && str_contains($primary, 'utm_')) {
            $warnings[] = 'Canonical URL contains tracking parameters (utm_*).';
        }

        $basePage = strtok($input['page_url'], '?') ?: $input['page_url'];
        $status = ! $primary ? 'Missing' : ($primary === $basePage ? 'Self-Referencing (Clean)' : 'Points to Alternate URL');

        return [
            'canonical_url' => $primary ?? 'None',
            'status' => $status,
            'warnings' => $warnings,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Canonical Status', 'value' => $result['status'], 'accent' => $result['warnings'] === [] ? 'success' : 'warning'],
                ['label' => 'Canonical URL', 'value' => $result['canonical_url'], 'accent' => 'primary'],
            ],
            'warnings' => $result['warnings'],
        ];
    }
}
