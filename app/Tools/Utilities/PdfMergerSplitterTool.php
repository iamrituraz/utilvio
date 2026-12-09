<?php

namespace App\Tools\Utilities;

use App\Tools\AbstractTool;
use setasign\Fpdi\Fpdi;

class PdfMergerSplitterTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'pdf-merger-splitter';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'PDF Merger & Splitter',
            'short_description' => 'Merge multiple PDF files or extract specific page ranges into a clean new PDF directly in PHP.',
            'category' => 'productivity-utilities',
            'tool_type' => 'utility',
            'icon' => 'files',
            'is_resource_intensive' => true,
            'calculation_config' => ['fair_use_key' => 'pdf_daily'],
            'methodology' => 'Imports PDF pages cleanly using setasign/fpdi and writes merged or split page ranges into a downloadable PDF within daily fair-use limits.',
            'example_input' => ['operation' => 'merge', 'page_range' => '1-2'],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'pdf_files', 'label' => 'Upload PDF File(s)', 'type' => 'files', 'accept' => 'application/pdf,.pdf', 'col' => 6],
            ['name' => 'operation', 'label' => 'Operation', 'type' => 'select', 'options' => ['merge' => 'Merge Uploaded PDFs', 'split' => 'Extract Page Range from First PDF'], 'default' => 'merge', 'col' => 3],
            ['name' => 'page_range', 'label' => 'Page Range (for Split, e.g. 1-3 or 2)', 'type' => 'text', 'default' => '1', 'col' => 3],
        ];
    }

    protected function rules(): array
    {
        return [
            'pdf_files' => ['nullable', 'array'],
            'operation' => ['required', 'in:merge,split'],
            'page_range' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function execute(array $input): array
    {
        $paths = array_values(array_filter((array) ($input['pdf_files'] ?? []), fn ($p) => is_string($p) && is_file($p)));
        if ($paths === []) {
            return ['valid' => false, 'error' => 'Please upload at least one valid PDF file.'];
        }

        try {
            $pdf = new Fpdi;
            $totalPages = 0;

            if ($input['operation'] === 'merge') {
                foreach ($paths as $path) {
                    $pageCount = $pdf->setSourceFile($path);
                    for ($p = 1; $p <= $pageCount; $p++) {
                        $tpl = $pdf->importPage($p);
                        $size = $pdf->getTemplateSize($tpl);
                        $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                        $pdf->useTemplate($tpl);
                        $totalPages++;
                    }
                }
            } else {
                $pageCount = $pdf->setSourceFile($paths[0]);
                $pages = $this->parsePages((string) ($input['page_range'] ?? '1'), $pageCount);
                foreach ($pages as $p) {
                    $tpl = $pdf->importPage($p);
                    $size = $pdf->getTemplateSize($tpl);
                    $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $pdf->useTemplate($tpl);
                    $totalPages++;
                }
            }

            $bytes = $pdf->Output('S');

            return [
                'valid' => true,
                'files_processed' => count($paths),
                'pages_output' => $totalPages,
                'output_kb' => round(strlen($bytes) / 1024, 2),
                'pdf_base64' => base64_encode($bytes),
            ];
        } catch (\Throwable $e) {
            return ['valid' => false, 'error' => 'Unable to process PDF: '.$e->getMessage()];
        }
    }

    public function formatOutput(array $result): array
    {
        if (! $result['valid']) {
            return ['summary' => [['label' => 'Status', 'value' => 'PDF Input Required', 'accent' => 'warning']], 'warnings' => [$result['error']]];
        }

        return [
            'summary' => [
                ['label' => 'Files Processed', 'value' => (string) $result['files_processed'], 'accent' => 'body'],
                ['label' => 'Pages in Output PDF', 'value' => (string) $result['pages_output'], 'accent' => 'primary'],
                ['label' => 'Output Size', 'value' => $result['output_kb'].' KB', 'accent' => 'success'],
            ],
            'download_artifact' => [
                'label' => 'Download Processed PDF',
                'filename' => 'processed-document.pdf',
                'mime' => 'application/pdf',
                'base64' => $result['pdf_base64'],
            ],
        ];
    }

    private function parsePages(string $spec, int $max): array
    {
        $pages = [];
        foreach (explode(',', $spec) as $part) {
            $part = trim($part);
            if (preg_match('/^(\d+)-(\d+)$/', $part, $m)) {
                $start = max(1, min($max, (int) $m[1]));
                $end = max($start, min($max, (int) $m[2]));
                for ($i = $start; $i <= $end; $i++) {
                    $pages[] = $i;
                }
            } elseif (is_numeric($part)) {
                $p = max(1, min($max, (int) $part));
                $pages[] = $p;
            }
        }

        return array_values(array_unique($pages)) ?: [1];
    }
}
