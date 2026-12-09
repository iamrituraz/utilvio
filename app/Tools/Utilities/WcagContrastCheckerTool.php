<?php

namespace App\Tools\Utilities;

use App\Tools\AbstractTool;

class WcagContrastCheckerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'wcag-contrast-checker';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'WCAG 2.1 Color Contrast & Accessibility Checker',
            'short_description' => 'Verify foreground/background contrast ratios against WCAG 2.1 AA and AAA standards for normal and large text.',
            'category' => 'productivity-utilities',
            'tool_type' => 'utility',
            'icon' => 'eye',
            'is_popular' => true,
            'methodology' => 'Computes sRGB linearized relative luminance L and contrast ratio (L1 + 0.05) / (L2 + 0.05) per W3C WCAG 2.1 specification.',
            'example_input' => ['foreground' => '#ffffff', 'background' => '#4f46e5'],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'foreground', 'label' => 'Foreground (Text) HEX', 'type' => 'color', 'default' => '#0f172a', 'col' => 6, 'required' => true],
            ['name' => 'background', 'label' => 'Background HEX', 'type' => 'color', 'default' => '#ffffff', 'col' => 6, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'foreground' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'background' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    public function execute(array $input): array
    {
        $l1 = $this->luminance($input['foreground']);
        $l2 = $this->luminance($input['background']);
        $ratio = (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);

        return [
            'foreground' => $input['foreground'],
            'background' => $input['background'],
            'ratio' => round($ratio, 2),
            'aa_normal' => $ratio >= 4.5,
            'aa_large' => $ratio >= 3.0,
            'aaa_normal' => $ratio >= 7.0,
            'aaa_large' => $ratio >= 4.5,
        ];
    }

    public function formatOutput(array $result): array
    {
        $preview = "<div class='p-4 rounded border' style='background:{$result['background']};color:{$result['foreground']};'>"
            .'<div class="fw-bold fs-5">Sample Accessible Heading (Large Text)</div>'
            .'<div class="small">Sample body paragraph demonstrating contrast readability at 14px.</div></div>';

        return [
            'summary' => [
                ['label' => 'Contrast Ratio', 'value' => $result['ratio'].' : 1', 'accent' => $result['aa_normal'] ? 'success' : 'danger'],
                ['label' => 'WCAG AA Normal (>=4.5:1)', 'value' => $result['aa_normal'] ? 'PASS' : 'FAIL', 'accent' => $result['aa_normal'] ? 'success' : 'danger'],
                ['label' => 'WCAG AAA Normal (>=7:1)', 'value' => $result['aaa_normal'] ? 'PASS' : 'FAIL', 'accent' => $result['aaa_normal'] ? 'success' : 'warning'],
                ['label' => 'WCAG AA Large (>=3:1)', 'value' => $result['aa_large'] ? 'PASS' : 'FAIL', 'accent' => $result['aa_large'] ? 'success' : 'danger'],
            ],
            'preview_html' => $preview,
        ];
    }

    private function luminance(string $hex): float
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
        $lin = function (int $c): float {
            $s = $c / 255;

            return $s <= 0.03928 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4;
        };

        return (0.2126 * $lin($r)) + (0.7152 * $lin($g)) + (0.0722 * $lin($b));
    }
}
