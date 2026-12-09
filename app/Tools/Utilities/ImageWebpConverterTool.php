<?php

namespace App\Tools\Utilities;

use App\Tools\AbstractTool;

class ImageWebpConverterTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'image-compression-webp-converter';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Image Compression & WebP Converter',
            'short_description' => 'Compress PNG/JPEG/GIF/WebP images using PHP GD, optionally resize max width, and export optimized WebP.',
            'category' => 'productivity-utilities',
            'tool_type' => 'utility',
            'icon' => 'image-down',
            'methodology' => 'Decodes uploaded raster images via PHP GD, applies optional proportional downscaling, and encodes to WebP at configurable quality (10–100).',
            'example_input' => ['quality' => 80, 'max_width' => 1200, 'sample_generate' => true],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'image_file', 'label' => 'Upload Image (PNG, JPG, WebP)', 'type' => 'file', 'accept' => 'image/png,image/jpeg,image/webp,image/gif', 'col' => 6],
            ['name' => 'quality', 'label' => 'WebP Quality (10–100)', 'type' => 'number', 'default' => 80, 'min' => 10, 'max' => 100, 'col' => 3],
            ['name' => 'max_width', 'label' => 'Max Width px (0 = keep)', 'type' => 'number', 'default' => 1600, 'min' => 0, 'max' => 8000, 'col' => 3],
            ['name' => 'sample_generate', 'label' => 'Generate a sample test graphic if no file is uploaded', 'type' => 'checkbox', 'default' => false, 'col' => 12],
        ];
    }

    protected function rules(): array
    {
        return [
            'image_file' => ['nullable', 'string'],
            'quality' => ['required', 'integer', 'min:10', 'max:100'],
            'max_width' => ['nullable', 'integer', 'min:0', 'max:8000'],
            'sample_generate' => ['nullable', 'boolean'],
        ];
    }

    public function execute(array $input): array
    {
        $path = $input['image_file'] ?? null;
        if ($path && is_string($path) && is_file($path)) {
            $rawBytes = (string) file_get_contents($path);
            $img = @imagecreatefromstring($rawBytes);
            if (! $img) {
                return ['valid' => false, 'error' => 'Unsupported or corrupted image file.'];
            }
            $origBytes = strlen($rawBytes);
        } elseif (! empty($input['sample_generate'])) {
            $img = imagecreatetruecolor(640, 360);
            $bg = imagecolorallocate($img, 79, 70, 229);
            imagefilledrectangle($img, 0, 0, 640, 360, $bg);
            ob_start();
            imagepng($img);
            $origBytes = strlen((string) ob_get_clean());
        } else {
            return ['valid' => false, 'error' => 'Please upload a PNG/JPG/WebP image or check sample generation.'];
        }

        $origW = imagesx($img);
        $origH = imagesy($img);
        $maxW = (int) ($input['max_width'] ?? 0);

        if ($maxW > 0 && $origW > $maxW) {
            $scaled = imagescale($img, $maxW);
            if ($scaled !== false) {
                imagedestroy($img);
                $img = $scaled;
            }
        }

        imagepalettetotruecolor($img);
        imagealphablending($img, true);
        imagesavealpha($img, true);

        ob_start();
        imagewebp($img, null, (int) $input['quality']);
        $webpBytes = (string) ob_get_clean();
        $outW = imagesx($img);
        $outH = imagesy($img);
        imagedestroy($img);

        $newSize = strlen($webpBytes);
        $savingsPct = $origBytes > 0 ? round((($origBytes - $newSize) / $origBytes) * 100, 1) : 0.0;

        return [
            'valid' => true,
            'orig_kb' => round($origBytes / 1024, 2),
            'webp_kb' => round($newSize / 1024, 2),
            'savings_pct' => $savingsPct,
            'dimensions' => "{$outW} × {$outH} px",
            'webp_base64' => base64_encode($webpBytes),
        ];
    }

    public function formatOutput(array $result): array
    {
        if (! $result['valid']) {
            return ['summary' => [['label' => 'Status', 'value' => 'No Image', 'accent' => 'warning']], 'warnings' => [$result['error']]];
        }

        return [
            'summary' => [
                ['label' => 'Original Size', 'value' => $result['orig_kb'].' KB', 'accent' => 'body'],
                ['label' => 'WebP Size', 'value' => $result['webp_kb'].' KB', 'accent' => 'success'],
                ['label' => 'Size Reduction', 'value' => $result['savings_pct'].'%', 'accent' => 'primary'],
                ['label' => 'Dimensions', 'value' => $result['dimensions'], 'accent' => 'body'],
            ],
            'preview_html' => '<img src="data:image/webp;base64,'.$result['webp_base64'].'" alt="WebP Preview" class="img-fluid rounded border" style="max-height:260px;">',
            'download_artifact' => [
                'label' => 'Optimized WebP Image',
                'filename' => 'optimized-image.webp',
                'mime' => 'image/webp',
                'base64' => $result['webp_base64'],
            ],
        ];
    }
}
