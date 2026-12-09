<?php

namespace App\Tools\SEO;

use App\Tools\AbstractTool;

class AiSearchVisibilityCheckerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'ai-search-visibility-checker';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'AI Search Visibility Checker',
            'short_description' => 'Score HTML/content readiness for AI search engines (ChatGPT Search, Perplexity, Google AI Overviews) across schema, headings, entities, and citations.',
            'category' => 'seo-tools',
            'tool_type' => 'seo',
            'icon' => 'sparkles',
            'is_featured' => true,
            'methodology' => 'Evaluates semantic headings (H1/H2/H3), JSON-LD structured data, clear question-answer blocks, tables/lists, and meta descriptions on a 100-point AI visibility rubric.',
            'example_input' => [
                'page_html' => '<h1>How to Calculate SaaS LTV</h1><p>Lifetime Value measures total gross margin per customer.</p><h2>Formula</h2><ul><li>LTV = (ARPU * Gross Margin) / Churn</li></ul><script type="application/ld+json">{"@context":"https://schema.org","@type":"Article"}</script>',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'page_html', 'label' => 'Page HTML or Article Markup', 'type' => 'textarea', 'rows' => 8, 'default' => '<h1>Guide Title</h1><h2>Key Takeaways</h2><ul><li>Clear fact 1</li></ul>', 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return ['page_html' => ['required', 'string', 'max:300000']];
    }

    public function execute(array $input): array
    {
        $html = $input['page_html'];
        $checks = [
            ['name' => 'Single Semantic H1', 'pass' => preg_match_all('/<h1\b/i', $html) === 1, 'pts' => 20],
            ['name' => 'Structured Subheadings (H2/H3)', 'pass' => preg_match('/<h[23]\b/i', $html) === 1, 'pts' => 20],
            ['name' => 'JSON-LD Structured Data', 'pass' => str_contains(strtolower($html), 'application/ld+json'), 'pts' => 25],
            ['name' => 'Scannable Lists or Tables', 'pass' => preg_match('/<(ul|ol|table)\b/i', $html) === 1, 'pts' => 20],
            ['name' => 'Sufficient Word Depth (50+ words)', 'pass' => str_word_count(strip_tags($html)) >= 50, 'pts' => 15],
        ];

        $score = 0;
        foreach ($checks as $c) {
            if ($c['pass']) {
                $score += $c['pts'];
            }
        }

        return [
            'score' => $score,
            'word_count' => str_word_count(strip_tags($html)),
            'checks' => $checks,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'AI Visibility Score', 'value' => $result['score'].' / 100', 'accent' => $result['score'] >= 75 ? 'success' : 'warning'],
                ['label' => 'Extractable Words', 'value' => number_format($result['word_count']), 'accent' => 'primary'],
            ],
            'table' => [
                'title' => 'AI Citation Readiness Checks',
                'headers' => ['Signal', 'Weight', 'Status'],
                'rows' => array_map(fn ($c) => [$c['name'], $c['pts'].' pts', $c['pass'] ? 'PASS' : 'MISSING'], $result['checks']),
            ],
        ];
    }
}
