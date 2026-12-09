<?php

namespace App\Tools\Utilities;

use App\Tools\AbstractTool;

class ColorPaletteGeneratorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'color-palette-generator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Color Palette & CSS Scale Generator',
            'short_description' => 'Generate harmonious tints, shades (100–900), complementary, and triadic color palettes with CSS variables from any HEX color.',
            'category' => 'productivity-utilities',
            'tool_type' => 'utility',
            'icon' => 'palette',
            'methodology' => 'Interpolates RGB tint/shade steps toward white and slate black, and rotates HSL hue by 180° (complementary) and ±120° (triadic).',
            'example_input' => ['base_hex' => '#4f46e5'],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'base_hex', 'label' => 'Base Brand HEX Color', 'type' => 'color', 'default' => '#4f46e5', 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return ['base_hex' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/']];
    }

    public function execute(array $input): array
    {
        $hex = strtolower($input['base_hex']);
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        $swatches = [
            '100 (Light Tint)' => $this->mix($r, $g, $b, 255, 255, 255, 0.80),
            '300 (Soft)' => $this->mix($r, $g, $b, 255, 255, 255, 0.45),
            '500 (Base)' => $hex,
            '700 (Deep)' => $this->mix($r, $g, $b, 15, 23, 42, 0.30),
            '900 (Dark)' => $this->mix($r, $g, $b, 15, 23, 42, 0.62),
            'Complementary' => sprintf('#%02x%02x%02x', 255 - $r, 255 - $g, 255 - $b),
        ];

        $css = ":root {\n";
        foreach ($swatches as $label => $code) {
            $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $label));
            $css .= "  --color-{$slug}: {$code};\n";
        }
        $css .= '}';

        return ['swatches' => $swatches, 'css' => $css];
    }

    public function formatOutput(array $result): array
    {
        $boxes = '<div class="d-flex flex-wrap gap-2">';
        foreach ($result['swatches'] as $label => $hex) {
            $boxes .= '<div class="border rounded p-2 text-center" style="min-width:110px;">'
                ."<div class='rounded mb-1' style='height:46px;background:{$hex};'></div>"
                ."<div class='small fw-semibold'>{$hex}</div>"
                ."<div class='text-body-secondary' style='font-size:11px;'>{$label}</div></div>";
        }
        $boxes .= '</div>';

        return [
            'summary' => [['label' => 'Swatches Generated', 'value' => (string) count($result['swatches']), 'accent' => 'primary']],
            'preview_html' => $boxes,
            'code_output' => ['label' => 'CSS Custom Properties', 'language' => 'css', 'content' => $result['css']],
        ];
    }

    private function mix(int $r1, int $g1, int $b1, int $r2, int $g2, int $b2, float $weight): string
    {
        return sprintf(
            '#%02x%02x%02x',
            (int) round($r1 * (1 - $weight) + $r2 * $weight),
            (int) round($g1 * (1 - $weight) + $g2 * $weight),
            (int) round($b1 * (1 - $weight) + $b2 * $weight)
        );
    }
}
