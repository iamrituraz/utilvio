<?php

namespace App\Tools\SEO;

use App\Tools\AbstractTool;

class OpenGraphImageGeneratorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'opengraph-image-generator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'OpenGraph Social Image Generator',
            'short_description' => 'Generate crisp 1200Ã—630 SVG OpenGraph & Twitter Card social share images with custom gradient, badge, and headline.',
            'category' => 'seo-tools',
            'tool_type' => 'seo',
            'icon' => 'image',
            'methodology' => 'Renders a vector 1200Ã—630 SVG social card with safe XML entity escaping and lets you download the SVG file or embed directly.',
            'example_input' => [
                'title' => '100+ Free Online Developer & AI Tools',
                'subtitle' => 'Calculate, validate, and optimize everything â€” 100% free forever.',
                'badge' => 'Every Days Tool',
                'bg_start' => '#0f172a',
                'bg_end' => '#4338ca',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'title', 'label' => 'Card Headline', 'type' => 'text', 'default' => '100+ Free Online Tools', 'col' => 8, 'required' => true],
            ['name' => 'badge', 'label' => 'Brand Badge', 'type' => 'text', 'default' => 'Every Days Tool', 'col' => 4],
            ['name' => 'subtitle', 'label' => 'Subtitle', 'type' => 'text', 'default' => 'Calculators, AI Cost Estimators & Developer Utilities', 'col' => 6],
            ['name' => 'bg_start', 'label' => 'Gradient Start Color', 'type' => 'color', 'default' => '#0f172a', 'col' => 3],
            ['name' => 'bg_end', 'label' => 'Gradient End Color', 'type' => 'color', 'default' => '#4f46e5', 'col' => 3],
        ];
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'badge' => ['nullable', 'string', 'max:40'],
            'bg_start' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'bg_end' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    public function execute(array $input): array
    {
        $title = htmlspecialchars($input['title'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $sub = htmlspecialchars((string) ($input['subtitle'] ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $badge = htmlspecialchars((string) ($input['badge'] ?? 'Every Days Tool'), ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="630" viewBox="0 0 1200 630">
  <defs>
    <linearGradient id="ogbg" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="{$input['bg_start']}"/>
      <stop offset="100%" stop-color="{$input['bg_end']}"/>
    </linearGradient>
  </defs>
  <rect width="1200" height="630" fill="url(#ogbg)"/>
  <rect x="80" y="90" width="240" height="48" rx="24" fill="rgba(255,255,255,0.16)"/>
  <text x="200" y="121" text-anchor="middle" fill="#ffffff" font-family="system-ui, sans-serif" font-size="22" font-weight="700">{$badge}</text>
  <text x="80" y="270" fill="#ffffff" font-family="system-ui, sans-serif" font-size="54" font-weight="700">{$title}</text>
  <text x="80" y="350" fill="#e2e8f0" font-family="system-ui, sans-serif" font-size="28">{$sub}</text>
  <text x="80" y="540" fill="#c7d2fe" font-family="system-ui, sans-serif" font-size="22">1200 x 630 OpenGraph Social Card</text>
</svg>
SVG;

        return ['svg' => $svg];
    }

    public function formatOutput(array $result): array
    {
        $b64 = base64_encode($result['svg']);

        return [
            'summary' => [
                ['label' => 'Dimensions', 'value' => '1200 Ã— 630 px', 'accent' => 'primary'],
                ['label' => 'Format', 'value' => 'Vector SVG', 'accent' => 'success'],
            ],
            'preview_html' => '<img src="data:image/svg+xml;base64,'.$b64.'" alt="OpenGraph Preview" class="img-fluid rounded border">',
            'download_artifact' => [
                'label' => 'OG Card SVG (1200x630)',
                'filename' => 'opengraph-card.svg',
                'mime' => 'image/svg+xml',
                'base64' => $b64,
            ],
            'code_output' => [
                'label' => 'SVG Source',
                'language' => 'xml',
                'content' => $result['svg'],
            ],
        ];
    }
}
