<?php

namespace App\Tools\Utilities;

use App\Tools\AbstractTool;

class WordCharacterCounterTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'word-character-counter';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Word, Character & Readability Counter',
            'short_description' => 'Count words, characters (with/without spaces), sentences, paragraphs, reading/speaking time, and top keyword density.',
            'category' => 'productivity-utilities',
            'tool_type' => 'utility',
            'icon' => 'pilcrow',
            'is_popular' => true,
            'methodology' => 'Measures reading time at 225 words/min and speaking time at 140 words/min while extracting top non-stopword keyword frequencies.',
            'example_input' => [
                'text' => "Free online tools save developers and businesses hours every week.\n\nAccurate calculators, JSON formatters, and SEO analyzers should always remain accessible without paywalls.",
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'text', 'label' => 'Text to Analyze', 'type' => 'textarea', 'rows' => 7, 'default' => 'Enter or paste text here to inspect word count and reading time.', 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return ['text' => ['required', 'string', 'max:500000']];
    }

    public function execute(array $input): array
    {
        $text = trim($input['text']);
        $wordsArr = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $wordCount = count($wordsArr);
        $chars = mb_strlen($text);
        $charsNoSpaces = mb_strlen((string) preg_replace('/\s+/u', '', $text));
        $sentences = preg_match_all('/[.!?]+(?:\s|$)/', $text);
        $paragraphs = count(array_filter(preg_split('/\R{2,}/', $text) ?: [], fn ($p) => trim($p) !== ''));

        $freq = [];
        foreach ($wordsArr as $w) {
            $clean = strtolower((string) preg_replace('/[^\p{L}\p{N}]/u', '', $w));
            if (mb_strlen($clean) >= 3) {
                $freq[$clean] = ($freq[$clean] ?? 0) + 1;
            }
        }
        arsort($freq);
        $top = [];
        foreach (array_slice($freq, 0, 8, true) as $word => $cnt) {
            $top[] = [$word, $cnt, $wordCount > 0 ? round(($cnt / $wordCount) * 100, 1).'%' : '0%'];
        }

        return [
            'words' => $wordCount,
            'chars' => $chars,
            'chars_no_spaces' => $charsNoSpaces,
            'sentences' => max($wordCount > 0 ? 1 : 0, (int) $sentences),
            'paragraphs' => max($wordCount > 0 ? 1 : 0, $paragraphs),
            'reading_min' => round($wordCount / 225, 1),
            'speaking_min' => round($wordCount / 140, 1),
            'top_keywords' => $top,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Words', 'value' => number_format($result['words']), 'accent' => 'primary'],
                ['label' => 'Characters', 'value' => number_format($result['chars']), 'accent' => 'body'],
                ['label' => 'Chars (no spaces)', 'value' => number_format($result['chars_no_spaces']), 'accent' => 'body'],
                ['label' => 'Sentences / Paragraphs', 'value' => $result['sentences'].' / '.$result['paragraphs'], 'accent' => 'body'],
                ['label' => 'Reading Time', 'value' => $result['reading_min'].' min', 'accent' => 'success'],
                ['label' => 'Speaking Time', 'value' => $result['speaking_min'].' min', 'accent' => 'body'],
            ],
            'table' => [
                'title' => 'Top Keyword Frequencies (3+ chars)',
                'headers' => ['Keyword', 'Count', 'Density'],
                'rows' => $result['top_keywords'],
            ],
        ];
    }
}
