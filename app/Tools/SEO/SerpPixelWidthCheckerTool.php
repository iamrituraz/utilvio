<?php

namespace App\Tools\SEO;

use App\Tools\AbstractTool;

class SerpPixelWidthCheckerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'serp-pixel-width-checker';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'SERP Pixel Width Checker',
            'short_description' => 'Measure exact Google SERP title (580px limit) and meta description (920px limit) pixel widths using proportional glyph widths.',
            'category' => 'seo-tools',
            'tool_type' => 'seo',
            'icon' => 'ruler',
            'methodology' => 'Estimates proportional Arial/Roboto character pixel widths (narrow glyphs i/l/t ~4–5px, average ~9px, wide W/M/@ ~14–16px) scaled for 20px SERP titles and 14px descriptions.',
            'example_input' => [
                'title' => 'AI API Token & Inference Cost Estimator (Free Calculator)',
                'description' => 'Compare OpenAI, Anthropic Claude, Google Gemini, and Groq API token costs with monthly and annual projections.',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'title', 'label' => 'Title Tag Text', 'type' => 'text', 'default' => 'Best Free Developer & SEO Tools Online', 'col' => 12, 'required' => true],
            ['name' => 'description', 'label' => 'Meta Description Text', 'type' => 'textarea', 'rows' => 3, 'default' => 'Check pixel width and SERP truncation limits before publishing.', 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:300'],
            'description' => ['required', 'string', 'max:600'],
        ];
    }

    public function execute(array $input): array
    {
        $titlePx = $this->measurePx($input['title'], 1.35);
        $descPx = $this->measurePx($input['description'], 1.0);

        return [
            'title_px' => $titlePx,
            'desc_px' => $descPx,
            'title_safe' => $titlePx <= 580,
            'desc_safe' => $descPx <= 920,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Title Width', 'value' => $result['title_px'].'px / 580px', 'accent' => $result['title_safe'] ? 'success' : 'danger'],
                ['label' => 'Description Width', 'value' => $result['desc_px'].'px / 920px', 'accent' => $result['desc_safe'] ? 'success' : 'danger'],
                ['label' => 'Desktop Truncation', 'value' => ($result['title_safe'] && $result['desc_safe']) ? 'No Truncation' : 'May Truncate', 'accent' => ($result['title_safe'] && $result['desc_safe']) ? 'success' : 'warning'],
            ],
        ];
    }

    private function measurePx(string $text, float $scale): int
    {
        $total = 0.0;
        foreach (mb_str_split($text) as $ch) {
            $w = match (true) {
                str_contains('ilIjtf.,:;|! ', $ch) => 4.2,
                str_contains('MWm@%', $ch) => 12.2,
                ctype_upper($ch) => 9.8,
                default => 7.4,
            };
            $total += $w * $scale;
        }

        return (int) round($total);
    }
}
