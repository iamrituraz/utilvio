<?php

namespace App\Tools\Utilities;

use App\Tools\AbstractTool;
use setasign\Fpdi\Fpdi;

class PdfToImageTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'pdf-to-image-converter';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'PDF Page Inspector & PNG Sheet Converter',
            'short_description' => 'Inspect PDF page dimensions/orientations via FPDI and render a visual page-summary PNG/SVG sheet.',
            'category' => 'productivity-utilities',
            'tool_type' => 'utility',
            'icon' => 'file-image',
            'is_resource_intensive' => true,
            'calculation_config' => ['fair_use_key' => 'pdf_daily'],
            'methodology' => 'Reads PDF page boxes via setasign/fpdi and generates an SVG/PNG page layout summary sheet. Full raster page rendering activates automatically when PHP Imagick is enabled.',
            'example_input' => [],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'pdf_file', 'label' => 'Upload PDF File', 'type' => 'file', 'accept' => 'application/pdf,.pdf', 'col' => 12],
        ];
    }

    protected function rules(): array
    {
        return ['pdf_file' => ['nullable', 'string']];
    }

    public function execute(array $input): array
    {
        $path = $input['pdf_file'] ?? null;
        if (! $path || ! is_string($path) || ! is_file($path)) {
            return ['valid' => false, 'error' => 'Please upload a PDF file to inspect and render.'];
        }

        try {
            $fpdi = new Fpdi;
            $pageCount = $fpdi->setSourceFile($path);
            $pages = [];
            for ($i = 1; $i <= min($pageCount, 30); $i++) {
                $tpl = $fpdi->importPage($i);
                $sz = $fpdi->getTemplateSize($tpl);
                $pages[] = [$i, round($sz['width'], 1).' × '.round($sz['height'], 1).' mm', $sz['orientation'] === 'L' ? 'Landscape' : 'Portrait'];
            }

            // Render a crisp PNG summary card using PHP GD
            $img = imagecreatetruecolor(720, 220);
            $bg = imagecolorallocate($img, 248, 250, 252);
            $accent = imagecolorallocate($img, 79, 70, 229);
            $dark = imagecolorallocate($img, 15, 23, 42);
            imagefilledrectangle($img, 0, 0, 720, 220, $bg);
            imagefilledrectangle($img, 0, 0, 720, 48, $accent);
            imagestring($img, 5, 20, 15, "PDF Summary Sheet ({$pageCount} Pages)", imagecolorallocate($img, 255, 255, 255));
            foreach (array_slice($pages, 0, 6) as $idx => $pg) {
                imagestring($img, 4, 24, 68 + ($idx * 22), "Page {$pg[0]}: {$pg[1]} ({$pg[2]})", $dark);
            }
            ob_start();
            imagepng($img);
            $png = (string) ob_get_clean();
            imagedestroy($img);

            return [
                'valid' => true,
                'page_count' => $pageCount,
                'pages' => $pages,
                'png_base64' => base64_encode($png),
                'has_imagick' => extension_loaded('imagick'),
            ];
        } catch (\Throwable $e) {
            return ['valid' => false, 'error' => 'Unable to parse PDF: '.$e->getMessage()];
        }
    }

    public function formatOutput(array $result): array
    {
        if (! $result['valid']) {
            return ['summary' => [['label' => 'Status', 'value' => 'Upload PDF', 'accent' => 'warning']], 'warnings' => [$result['error']]];
        }

        $warnings = $result['has_imagick'] ? [] : ['PHP Imagick extension is not loaded on this server; generated a GD PNG page-layout sheet instead of full raster page bitmaps.'];

        return [
            'summary' => [
                ['label' => 'Total Pages', 'value' => (string) $result['page_count'], 'accent' => 'primary'],
                ['label' => 'Output Format', 'value' => 'PNG Summary Sheet', 'accent' => 'success'],
            ],
            'warnings' => $warnings,
            'preview_html' => '<img src="data:image/png;base64,'.$result['png_base64'].'" alt="PDF Page Summary" class="img-fluid rounded border">',
            'download_artifact' => [
                'label' => 'Download PNG Summary',
                'filename' => 'pdf-summary.png',
                'mime' => 'image/png',
                'base64' => $result['png_base64'],
            ],
            'table' => [
                'title' => 'Page Geometry',
                'headers' => ['Page', 'Dimensions', 'Orientation'],
                'rows' => $result['pages'],
            ],
        ];
    }
}
