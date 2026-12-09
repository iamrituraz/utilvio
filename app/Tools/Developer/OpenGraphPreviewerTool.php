<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class OpenGraphPreviewerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'opengraph-previewer';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'OpenGraph & Social Card Previewer',
            'short_description' => 'Extract and validate OpenGraph and Twitter/X social card meta tags from HTML head markup with live card preview.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'share-2',
            'methodology' => 'Parses HTML <meta property="og:*"> and <meta name="twitter:*"> tags via DOMDocument and renders a clean social card preview alongside missing-tag diagnostics.',
            'example_input' => [
                'html_head' => "<meta property=\"og:title\" content=\"Every Days Tool â€” 100+ Free Online Tools\">\n<meta property=\"og:description\" content=\"Free calculators, AI cost estimators, and developer utilities.\">\n<meta property=\"og:url\" content=\"https://everydaystool.com\">\n<meta name=\"twitter:card\" content=\"summary_large_image\">",
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'html_head', 'label' => 'HTML <head> Meta Tags', 'type' => 'textarea', 'rows' => 7, 'default' => '<meta property="og:title" content="Example Title"><meta property="og:description" content="Example summary.">', 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return ['html_head' => ['required', 'string', 'max:100000']];
    }

    public function execute(array $input): array
    {
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><html><head>'.$input['html_head'].'</head></html>');
        libxml_clear_errors();

        $tags = [];
        foreach ($dom->getElementsByTagName('meta') as $meta) {
            $key = $meta->getAttribute('property') ?: $meta->getAttribute('name');
            $content = $meta->getAttribute('content');
            if ($key !== '' && $content !== '') {
                $tags[$key] = $content;
            }
        }

        $required = ['og:title', 'og:description', 'og:image', 'og:url', 'twitter:card'];
        $missing = array_values(array_filter($required, fn ($k) => empty($tags[$k])));

        return [
            'tags' => $tags,
            'missing' => $missing,
            'title' => $tags['og:title'] ?? $tags['twitter:title'] ?? 'Missing og:title',
            'description' => $tags['og:description'] ?? $tags['twitter:description'] ?? 'Missing og:description',
            'url' => $tags['og:url'] ?? '',
            'image' => $tags['og:image'] ?? '',
        ];
    }

    public function formatOutput(array $result): array
    {
        $titleEsc = e($result['title']);
        $descEsc = e($result['description']);
        $urlEsc = e($result['url'] ?: 'example.com');

        $preview = "<div class='border rounded-3 overflow-hidden bg-body' style='max-width:520px;'>"
            ."<div class='p-3'><div class='text-uppercase text-body-secondary' style='font-size:11px;'>{$urlEsc}</div>"
            ."<div class='fw-bold mt-1'>{$titleEsc}</div>"
            ."<div class='small text-body-secondary mt-1'>{$descEsc}</div></div></div>";

        return [
            'summary' => [
                ['label' => 'Meta Tags Found', 'value' => (string) count($result['tags']), 'accent' => 'primary'],
                ['label' => 'Missing Recommended', 'value' => (string) count($result['missing']), 'accent' => count($result['missing']) > 0 ? 'warning' : 'success'],
            ],
            'preview_html' => $preview,
            'warnings' => $result['missing'] !== [] ? ['Missing recommended tags: '.implode(', ', $result['missing'])] : [],
            'table' => [
                'title' => 'Extracted Social Meta Tags',
                'headers' => ['Tag', 'Content'],
                'rows' => array_map(fn ($k, $v) => [$k, $v], array_keys($result['tags']), $result['tags']),
            ],
        ];
    }
}
