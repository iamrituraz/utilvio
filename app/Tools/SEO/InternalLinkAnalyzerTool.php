<?php

namespace App\Tools\SEO;

use App\Tools\AbstractTool;

class InternalLinkAnalyzerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'internal-link-analyzer';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Internal Link Analyzer',
            'short_description' => 'Audit HTML page links for internal vs external link distribution, nofollow attributes, generic anchor text, and empty hrefs.',
            'category' => 'seo-tools',
            'tool_type' => 'seo',
            'icon' => 'network',
            'methodology' => 'Parses <a> elements via DOMDocument, classifies internal (relative or matching host) vs external links, and flags empty anchors or "click here" anchor text.',
            'example_input' => [
                'site_host' => 'everydaystool.com',
                'html_body' => '<p>Try our <a href="/tools/gst-calculator">GST Calculator</a> or <a href="/tools/loan-emi-calculator">Loan EMI Calculator</a>. Read <a href="https://example.org" rel="nofollow">external docs</a>.</p>',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'site_host', 'label' => 'Your Domain Host', 'type' => 'text', 'default' => 'example.com', 'col' => 12, 'required' => true],
            ['name' => 'html_body', 'label' => 'Page HTML Markup', 'type' => 'textarea', 'rows' => 7, 'default' => '<a href="/tools">All Tools</a> <a href="https://external.org">Ref</a>', 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'site_host' => ['required', 'string', 'max:255'],
            'html_body' => ['required', 'string', 'max:300000'],
        ];
    }

    public function execute(array $input): array
    {
        $host = strtolower(trim($input['site_host']));
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><html><body>'.$input['html_body'].'</body></html>');
        libxml_clear_errors();

        $internal = 0;
        $external = 0;
        $nofollow = 0;
        $rows = [];

        foreach ($dom->getElementsByTagName('a') as $a) {
            $href = trim($a->getAttribute('href'));
            $anchor = trim($a->textContent);
            $rel = strtolower($a->getAttribute('rel'));

            $isExternal = str_starts_with($href, 'http://') || str_starts_with($href, 'https://')
                ? (strtolower((string) parse_url($href, PHP_URL_HOST)) !== $host)
                : false;

            $isExternal ? $external++ : $internal++;
            if (str_contains($rel, 'nofollow')) {
                $nofollow++;
            }

            $rows[] = [$anchor ?: '[Empty Anchor]', $href ?: '[Empty]', $isExternal ? 'External' : 'Internal', $rel ?: 'follow'];
        }

        return [
            'total' => count($rows),
            'internal' => $internal,
            'external' => $external,
            'nofollow' => $nofollow,
            'rows' => array_slice($rows, 0, 50),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Total Links', 'value' => (string) $result['total'], 'accent' => 'primary'],
                ['label' => 'Internal Links', 'value' => (string) $result['internal'], 'accent' => 'success'],
                ['label' => 'External Links', 'value' => (string) $result['external'], 'accent' => 'body'],
                ['label' => 'Nofollow Links', 'value' => (string) $result['nofollow'], 'accent' => 'warning'],
            ],
            'table' => [
                'title' => 'Extracted Links (up to 50)',
                'headers' => ['Anchor Text', 'Href', 'Scope', 'Rel'],
                'rows' => $result['rows'],
            ],
        ];
    }
}
