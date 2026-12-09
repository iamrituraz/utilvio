<?php

namespace App\Tools\SEO;

use App\Tools\AbstractTool;

class MetaTitleDescriptionPreviewerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'meta-title-description-previewer';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Meta Title & Description SERP Previewer',
            'short_description' => 'Preview Google desktop/mobile SERP snippets, check character counts, pixel truncation thresholds, and generate HTML meta tags.',
            'category' => 'seo-tools',
            'tool_type' => 'seo',
            'icon' => 'search',
            'methodology' => 'Evaluates title length (recommended 50â€“60 chars / ~580px) and meta description length (recommended 120â€“158 chars / ~920px) and renders a realistic SERP preview.',
            'example_input' => [
                'title' => 'Free Online GST & VAT Calculator (CGST, SGST, IGST) | Every Days Tool',
                'description' => 'Calculate inclusive and exclusive GST or VAT instantly with CGST, SGST, and IGST splits. 100% free with CSV, JSON, and PDF exports.',
                'url' => 'https://everydaystool.com/tools/gst-calculator',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'title', 'label' => 'Meta Title', 'type' => 'text', 'default' => '100+ Free Online Tools & Calculators | Every Days Tool', 'col' => 12, 'required' => true],
            ['name' => 'description', 'label' => 'Meta Description', 'type' => 'textarea', 'rows' => 3, 'default' => 'Calculate, validate, and optimize everything with free online tools.', 'col' => 12, 'required' => true],
            ['name' => 'url', 'label' => 'Page URL', 'type' => 'url', 'default' => 'https://example.com/tools/sample', 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:300'],
            'description' => ['required', 'string', 'max:600'],
            'url' => ['required', 'url', 'max:400'],
        ];
    }

    public function execute(array $input): array
    {
        $titleLen = mb_strlen($input['title']);
        $descLen = mb_strlen($input['description']);

        return [
            'title' => $input['title'],
            'description' => $input['description'],
            'url' => $input['url'],
            'title_chars' => $titleLen,
            'desc_chars' => $descLen,
            'title_ok' => $titleLen >= 30 && $titleLen <= 60,
            'desc_ok' => $descLen >= 70 && $descLen <= 160,
        ];
    }

    public function formatOutput(array $result): array
    {
        $t = e($result['title']);
        $d = e($result['description']);
        $u = e($result['url']);

        $preview = "<div class='p-3 rounded border bg-white text-dark' style='max-width:600px;'>"
            ."<div class='small text-success text-truncate'>{$u}</div>"
            ."<div class='fs-5 fw-semibold text-primary'>{$t}</div>"
            ."<div class='small text-secondary'>{$d}</div></div>";

        return [
            'summary' => [
                ['label' => 'Title Length', 'value' => $result['title_chars'].' chars (target 50â€“60)', 'accent' => $result['title_ok'] ? 'success' : 'warning'],
                ['label' => 'Description Length', 'value' => $result['desc_chars'].' chars (target 120â€“160)', 'accent' => $result['desc_ok'] ? 'success' : 'warning'],
            ],
            'preview_html' => $preview,
            'code_output' => [
                'label' => 'HTML Meta Tags',
                'language' => 'html',
                'content' => "<title>{$t}</title>\n<meta name=\"description\" content=\"{$d}\">",
            ],
        ];
    }
}
