<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class RestApiBuilderTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'rest-api-builder';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'REST API Request Builder & Code Generator',
            'short_description' => 'Build structured HTTP requests with headers and JSON payloads and export ready-to-run cURL, PHP Laravel Http, and JS fetch snippets.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'send',
            'methodology' => 'Constructs normalized HTTP requests, validates URLs and JSON request bodies, and generates clean copy-ready cURL, PHP Http::withHeaders(), and browser fetch() snippets without storing auth secrets.',
            'example_input' => [
                'method' => 'POST',
                'url' => 'https://api.example.com/v1/orders',
                'headers' => "Accept: application/json\nContent-Type: application/json",
                'bearer_token' => 'YOUR_API_TOKEN',
                'body_json' => '{"product_id":101,"quantity":2}',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'method', 'label' => 'HTTP Method', 'type' => 'select', 'options' => ['GET' => 'GET', 'POST' => 'POST', 'PUT' => 'PUT', 'PATCH' => 'PATCH', 'DELETE' => 'DELETE'], 'default' => 'GET', 'col' => 3, 'required' => true],
            ['name' => 'url', 'label' => 'Endpoint URL', 'type' => 'url', 'default' => 'https://api.example.com/v1/items', 'col' => 9, 'required' => true],
            ['name' => 'bearer_token', 'label' => 'Bearer Token Placeholder', 'type' => 'text', 'default' => '', 'col' => 12, 'placeholder' => 'Optional Authorization: Bearer <token>'],
            ['name' => 'headers', 'label' => 'Headers (Key: Value per line)', 'type' => 'textarea', 'rows' => 3, 'default' => "Accept: application/json\nContent-Type: application/json", 'col' => 6],
            ['name' => 'body_json', 'label' => 'JSON Body (for POST/PUT/PATCH)', 'type' => 'textarea', 'rows' => 3, 'default' => '{"sample":"value"}', 'col' => 6],
        ];
    }

    protected function rules(): array
    {
        return [
            'method' => ['required', 'in:GET,POST,PUT,PATCH,DELETE'],
            'url' => ['required', 'url', 'max:2000'],
            'bearer_token' => ['nullable', 'string', 'max:1000'],
            'headers' => ['nullable', 'string', 'max:5000'],
            'body_json' => ['nullable', 'string', 'max:50000'],
        ];
    }

    public function execute(array $input): array
    {
        $method = $input['method'];
        $url = trim($input['url']);
        $headers = $this->parseHeaders((string) ($input['headers'] ?? ''));

        if (! empty($input['bearer_token'])) {
            $headers['Authorization'] = 'Bearer '.trim($input['bearer_token']);
        }

        $hasBody = in_array($method, ['POST', 'PUT', 'PATCH'], true) && trim((string) ($input['body_json'] ?? '')) !== '';
        $bodyValid = true;
        $compactBody = '';

        if ($hasBody) {
            $decoded = json_decode((string) $input['body_json'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $bodyValid = false;
                $compactBody = trim((string) $input['body_json']);
            } else {
                $compactBody = (string) json_encode($decoded, JSON_UNESCAPED_SLASHES);
            }
        }

        // Build cURL
        $curl = ["curl -X {$method} ".escapeshellarg($url)];
        foreach ($headers as $k => $v) {
            $curl[] = '  -H '.escapeshellarg("{$k}: {$v}");
        }
        if ($hasBody) {
            $curl[] = '  -d '.escapeshellarg($compactBody);
        }
        $curlSnippet = implode(" \\\n", $curl);

        // Build PHP Laravel Http snippet
        $phpHeaders = var_export($headers, true);
        $phpSnippet = "use Illuminate\\Support\\Facades\\Http;\n\n\$response = Http::withHeaders({$phpHeaders})\n"
            .'    ->'.strtolower($method)."('{$url}'".($hasBody ? ", json_decode('".addslashes($compactBody)."', true)" : '').');';

        return [
            'method' => $method,
            'url' => $url,
            'header_count' => count($headers),
            'body_valid' => $bodyValid,
            'curl' => $curlSnippet,
            'php' => $phpSnippet,
        ];
    }

    public function formatOutput(array $result): array
    {
        $warnings = [];
        if (! $result['body_valid']) {
            $warnings[] = 'Request body is not valid JSON. Verify JSON syntax before sending.';
        }

        return [
            'summary' => [
                ['label' => 'HTTP Method', 'value' => $result['method'], 'accent' => 'primary'],
                ['label' => 'Headers', 'value' => (string) $result['header_count'], 'accent' => 'body'],
                ['label' => 'Body JSON', 'value' => $result['body_valid'] ? 'Valid' : 'Invalid JSON', 'accent' => $result['body_valid'] ? 'success' : 'warning'],
            ],
            'code_output' => [
                'label' => 'cURL & PHP Laravel Http Snippets',
                'language' => 'bash',
                'content' => "# cURL\n".$result['curl']."\n\n# PHP (Laravel Http Client)\n".$result['php'],
            ],
            'warnings' => $warnings,
        ];
    }

    private function parseHeaders(string $raw): array
    {
        $headers = [];
        foreach (preg_split('/\r\n|\r|\n/', $raw) ?: [] as $line) {
            if (str_contains($line, ':')) {
                [$k, $v] = explode(':', $line, 2);
                $k = trim($k);
                if ($k !== '') {
                    $headers[$k] = trim($v);
                }
            }
        }

        return $headers;
    }
}
