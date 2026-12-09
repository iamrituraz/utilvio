<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class HttpSecurityHeaderAnalyzerTool extends AbstractTool
{
    private const HEADERS = [
        'strict-transport-security' => ['label' => 'Strict-Transport-Security (HSTS)', 'weight' => 20],
        'content-security-policy' => ['label' => 'Content-Security-Policy (CSP)', 'weight' => 25],
        'x-frame-options' => ['label' => 'X-Frame-Options', 'weight' => 15],
        'x-content-type-options' => ['label' => 'X-Content-Type-Options', 'weight' => 15],
        'referrer-policy' => ['label' => 'Referrer-Policy', 'weight' => 15],
        'permissions-policy' => ['label' => 'Permissions-Policy', 'weight' => 10],
    ];

    public function getSlug(): string
    {
        return 'http-security-header-analyzer';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'HTTP Security Header Analyzer',
            'short_description' => 'Audit HTTP response headers for HSTS, CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, and Permissions-Policy.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'shield-alert',
            'methodology' => 'Scores pasted HTTP response headers against OWASP recommended security headers (100-point rubric) with actionable remediation notes.',
            'example_input' => [
                'raw_headers' => "HTTP/2 200\nStrict-Transport-Security: max-age=31536000; includeSubDomains\nX-Frame-Options: SAMEORIGIN\nX-Content-Type-Options: nosniff\nReferrer-Policy: strict-origin-when-cross-origin",
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'raw_headers', 'label' => 'Raw HTTP Response Headers (e.g. from curl -I)', 'type' => 'textarea', 'rows' => 7, 'default' => "Strict-Transport-Security: max-age=31536000\nX-Content-Type-Options: nosniff", 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return ['raw_headers' => ['required', 'string', 'max:50000']];
    }

    public function execute(array $input): array
    {
        $parsed = [];
        foreach (preg_split('/\r\n|\r|\n/', $input['raw_headers']) ?: [] as $line) {
            if (str_contains($line, ':')) {
                [$k, $v] = explode(':', $line, 2);
                $parsed[strtolower(trim($k))] = trim($v);
            }
        }

        $score = 0;
        $rows = [];
        foreach (self::HEADERS as $key => $cfg) {
            $present = ! empty($parsed[$key]);
            if ($present) {
                $score += $cfg['weight'];
            }
            $rows[] = [$cfg['label'], $present ? 'Present' : 'Missing', $present ? $parsed[$key] : "Recommended (+{$cfg['weight']} pts)"];
        }

        $grade = match (true) {
            $score >= 90 => 'A+',
            $score >= 75 => 'A',
            $score >= 60 => 'B',
            $score >= 40 => 'C',
            default => 'D',
        };

        return [
            'score' => $score,
            'grade' => $grade,
            'rows' => $rows,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Security Score', 'value' => $result['score'].' / 100', 'accent' => $result['score'] >= 75 ? 'success' : 'warning'],
                ['label' => 'Grade', 'value' => $result['grade'], 'accent' => 'primary'],
            ],
            'table' => [
                'title' => 'Header Audit Matrix',
                'headers' => ['Header', 'Status', 'Value / Recommendation'],
                'rows' => $result['rows'],
            ],
        ];
    }
}
