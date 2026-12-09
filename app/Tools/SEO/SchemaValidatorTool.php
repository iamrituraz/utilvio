<?php

namespace App\Tools\SEO;

use App\Tools\AbstractTool;

class SchemaValidatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'schema-validator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Schema Markup Validator',
            'short_description' => 'Validate JSON-LD Schema.org blocks for valid JSON syntax, @context, @type, and required type-specific properties.',
            'category' => 'seo-tools',
            'tool_type' => 'seo',
            'icon' => 'check-circle-2',
            'methodology' => 'Extracts JSON-LD from raw JSON or <script type="application/ld+json"> tags and validates @context, @type, and Google Rich Results recommended fields.',
            'example_input' => [
                'json_ld' => '{"@context":"https://schema.org","@type":"Article","headline":"Complete Guide","author":{"@type":"Person","name":"Alex"}}',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'json_ld', 'label' => 'JSON-LD or <script> Tag', 'type' => 'textarea', 'rows' => 7, 'default' => '{"@context":"https://schema.org","@type":"WebSite","name":"Every Days Tool","url":"https://everydaystool.com"}', 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return ['json_ld' => ['required', 'string', 'max:200000']];
    }

    public function execute(array $input): array
    {
        $raw = trim($input['json_ld']);
        if (preg_match('/<script[^>]*>(.*?)<\/script>/is', $raw, $m)) {
            $raw = trim($m[1]);
        }

        $data = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($data)) {
            return ['valid' => false, 'type' => 'Unknown', 'errors' => ['Invalid JSON: '.json_last_error_msg()]];
        }

        $errors = [];
        if (empty($data['@context']) || ! str_contains(strtolower((string) $data['@context']), 'schema.org')) {
            $errors[] = 'Missing or invalid "@context" (expected https://schema.org).';
        }
        $type = $data['@type'] ?? null;
        if (empty($type)) {
            $errors[] = 'Missing required "@type" property.';
        }

        if ($type === 'Article' && empty($data['headline'])) {
            $errors[] = 'Article schema should include "headline".';
        }
        if ($type === 'Product' && empty($data['name'])) {
            $errors[] = 'Product schema requires "name".';
        }
        if ($type === 'FAQPage' && empty($data['mainEntity'])) {
            $errors[] = 'FAQPage schema requires "mainEntity" array.';
        }

        return [
            'valid' => $errors === [],
            'type' => is_string($type) ? $type : json_encode($type),
            'errors' => $errors,
            'pretty' => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Schema Validation', 'value' => $result['valid'] ? 'Valid JSON-LD' : 'Issues Found', 'accent' => $result['valid'] ? 'success' : 'danger'],
                ['label' => 'Detected @type', 'value' => (string) $result['type'], 'accent' => 'primary'],
            ],
            'warnings' => $result['errors'],
            'code_output' => ! empty($result['pretty']) ? ['label' => 'Normalized JSON-LD', 'language' => 'json', 'content' => $result['pretty']] : null,
        ];
    }
}
