<?php

namespace App\Services\Export;

use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportService
{
    public function downloadJson(string $slug, array $payload): StreamedResponse
    {
        $filename = "{$slug}-result-".now()->format('Ymd-His').'.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json; charset=utf-8',
        ]);
    }

    public function downloadCsv(string $slug, array $formatted): StreamedResponse
    {
        $filename = "{$slug}-result-".now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($formatted) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            if (! empty($formatted['summary'])) {
                fputcsv($out, ['Metric', 'Value']);
                foreach ($formatted['summary'] as $item) {
                    fputcsv($out, [$item['label'] ?? '', $item['value'] ?? '']);
                }
                fputcsv($out, []);
            }

            if (! empty($formatted['table']['headers'])) {
                fputcsv($out, $formatted['table']['headers']);
                foreach ($formatted['table']['rows'] ?? [] as $row) {
                    fputcsv($out, array_map(fn ($cell) => is_scalar($cell) ? (string) $cell : json_encode($cell), $row));
                }
            } elseif (! empty($formatted['raw'])) {
                fputcsv($out, ['Key', 'Value']);
                foreach ($formatted['raw'] as $k => $v) {
                    fputcsv($out, [(string) $k, is_scalar($v) ? (string) $v : json_encode($v)]);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=utf-8',
        ]);
    }

    public function downloadPdf(string $slug, string $title, array $formatted, array $inputs = []): StreamedResponse
    {
        $options = new Options;
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $html = view('exports.tool-result-pdf', [
            'title' => $title,
            'slug' => $slug,
            'formatted' => $formatted,
            'inputs' => $inputs,
            'generatedAt' => now()->toDateTimeString(),
        ])->render();

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = "{$slug}-report-".now()->format('Ymd-His').'.pdf';
        $pdfContent = $dompdf->output();

        return response()->streamDownload(function () use ($pdfContent) {
            echo $pdfContent;
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
