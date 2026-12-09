<?php

namespace App\Tools\Utilities;

use App\Tools\AbstractTool;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\SvgWriter;

class QrCodeGeneratorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'qr-code-generator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'QR Code Generator',
            'short_description' => 'Generate crisp, scannable vector SVG QR codes for URLs, text, or contact links with configurable size and error correction.',
            'category' => 'productivity-utilities',
            'tool_type' => 'utility',
            'icon' => 'qr-code',
            'is_popular' => true,
            'methodology' => 'Generates ISO/IEC 18004 compliant vector QR codes via endroid/qr-code with configurable Reed-Solomon error correction (L, M, Q, H).',
            'example_input' => ['content' => 'https://everydaystool.com/tools', 'size' => 280, 'ecc' => 'M'],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'content', 'label' => 'URL or Text Content', 'type' => 'textarea', 'rows' => 3, 'default' => 'https://everydaystool.com', 'col' => 12, 'required' => true],
            ['name' => 'size', 'label' => 'Size (px)', 'type' => 'number', 'default' => 280, 'min' => 100, 'max' => 1000, 'col' => 6],
            ['name' => 'ecc', 'label' => 'Error Correction Level', 'type' => 'select', 'options' => ['L' => 'Low (7%)', 'M' => 'Medium (15%)', 'Q' => 'Quartile (25%)', 'H' => 'High (30%)'], 'default' => 'M', 'col' => 6],
        ];
    }

    protected function rules(): array
    {
        return [
            'content' => ['required', 'string', 'max:2000'],
            'size' => ['required', 'integer', 'min:100', 'max:1000'],
            'ecc' => ['required', 'in:L,M,Q,H'],
        ];
    }

    public function execute(array $input): array
    {
        $level = match ($input['ecc']) {
            'L' => ErrorCorrectionLevel::Low,
            'Q' => ErrorCorrectionLevel::Quartile,
            'H' => ErrorCorrectionLevel::High,
            default => ErrorCorrectionLevel::Medium,
        };

        $builder = new Builder(
            writer: new SvgWriter,
            data: $input['content'],
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: $level,
            size: (int) $input['size'],
            margin: 12,
        );

        $qr = $builder->build();
        $svg = $qr->getString();

        return [
            'chars' => mb_strlen($input['content']),
            'size' => (int) $input['size'],
            'ecc' => $input['ecc'],
            'svg' => $svg,
            'svg_base64' => base64_encode($svg),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Encoded Length', 'value' => $result['chars'].' chars', 'accent' => 'primary'],
                ['label' => 'Dimensions', 'value' => $result['size'].' Ã— '.$result['size'].' px', 'accent' => 'body'],
                ['label' => 'Error Correction', 'value' => 'Level '.$result['ecc'], 'accent' => 'success'],
            ],
            'preview_html' => '<div class="d-inline-block p-3 bg-white rounded border"><img src="data:image/svg+xml;base64,'.$result['svg_base64'].'" alt="Generated QR Code" width="'.$result['size'].'" height="'.$result['size'].'"></div>',
            'download_artifact' => [
                'label' => 'Download QR Code SVG',
                'filename' => 'qrcode.svg',
                'mime' => 'image/svg+xml',
                'base64' => $result['svg_base64'],
            ],
        ];
    }
}
