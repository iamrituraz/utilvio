<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class OpenApiValidatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'openapi-validator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'OpenAPI / Swagger Validator',
            'short_description' => 'Validate OpenAPI 3.x / Swagger 2.0 JSON specifications, inspect endpoint inventory, and detect missing response definitions.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'file-check-2',
            'methodology' => 'Validates OpenAPI/Swagger JSON root structure (openapi/swagger version, info.title, info.version, paths), HTTP methods, and response schemas.',
            'example_input' => [
                'spec_json' => '{"openapi":"3.1.0","info":{"title":"Every Days Tool API","version":"1.0.0"},"paths":{"/api/v1/tools":{"get":{"summary":"List tools","responses":{"200":{"description":"OK"}}}},"/api/v1/tools/{slug}/execute":{"post":{"summary":"Execute tool","responses":{"200":{"description":"Executed"}}}}}}',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'spec_json', 'label' => 'OpenAPI / Swagger JSON', 'type' => 'textarea', 'rows' => 8, 'default' => '{"openapi":"3.0.3","info":{"title":"Sample API","version":"1.0.0"},"paths":{"/health":{"get":{"responses":{"200":{"description":"OK"}}}}}}', 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return ['spec_json' => ['required', 'string', 'max:500000']];
    }

    public function execute(array $input): array
    {
        $spec = json_decode($input['spec_json'], true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($spec)) {
            return ['valid' => false, 'errors' => ['Invalid JSON: '.json_last_error_msg()], 'endpoints' => [], 'version' => 'Unknown'];
        }

        $errors = [];
        $version = $spec['openapi'] ?? $spec['swagger'] ?? null;
        if (! $version) {
            $errors[] = 'Missing "openapi" (3.x) or "swagger" (2.0) version field.';
        }
        if (empty($spec['info']['title']) || empty($spec['info']['version'])) {
            $errors[] = 'Missing required "info.title" or "info.version".';
        }
        if (empty($spec['paths']) || ! is_array($spec['paths'])) {
            $errors[] = 'Missing non-empty "paths" object.';
        }

        $endpoints = [];
        $httpMethods = ['get', 'post', 'put', 'patch', 'delete', 'options', 'head'];
        foreach (($spec['paths'] ?? []) as $path => $pathItem) {
            if (! is_array($pathItem)) {
                continue;
            }
            foreach ($pathItem as $method => $op) {
                if (! in_array(strtolower((string) $method), $httpMethods, true) || ! is_array($op)) {
                    continue;
                }
                if (empty($op['responses']) || ! is_array($op['responses'])) {
                    $errors[] = strtoupper((string) $method)." {$path} is missing \"responses\".";
                }
                $endpoints[] = [
                    'method' => strtoupper((string) $method),
                    'path' => (string) $path,
                    'summary' => (string) ($op['summary'] ?? $op['operationId'] ?? 'â€”'),
                ];
            }
        }

        return [
            'valid' => $errors === [],
            'version' => (string) ($version ?? 'Unknown'),
            'title' => (string) ($spec['info']['title'] ?? 'Untitled'),
            'errors' => $errors,
            'endpoints' => $endpoints,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Spec Status', 'value' => $result['valid'] ? 'Valid OpenAPI' : 'Validation Errors', 'accent' => $result['valid'] ? 'success' : 'danger'],
                ['label' => 'Version', 'value' => $result['version'], 'accent' => 'primary'],
                ['label' => 'Endpoints', 'value' => (string) count($result['endpoints']), 'accent' => 'body'],
            ],
            'warnings' => $result['errors'],
            'table' => [
                'title' => 'Discovered API Endpoints',
                'headers' => ['Method', 'Path', 'Summary'],
                'rows' => array_map(fn ($e) => [$e['method'], $e['path'], $e['summary']], $result['endpoints']),
            ],
        ];
    }
}
