<?php

namespace App\Tools\Utilities;

use App\Tools\AbstractTool;
use Illuminate\Support\Str;

class UuidUlidGeneratorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'uuid-ulid-generator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'UUID (v4 / v7) & ULID Generator',
            'short_description' => 'Bulk-generate cryptographically random UUID v4, time-ordered UUID v7, and monotonic Crockford Base32 ULIDs.',
            'category' => 'productivity-utilities',
            'tool_type' => 'utility',
            'icon' => 'fingerprint',
            'is_popular' => true,
            'methodology' => 'Uses Laravel Str::uuid() (RFC 4122 v4), Str::uuid7() (RFC 9562 time-ordered v7), and Str::ulid() (26-char Crockford Base32) powered by PHP CSPRNG random_bytes().',
            'example_input' => ['format' => 'uuid4', 'count' => 10, 'uppercase' => false],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'format', 'label' => 'Identifier Format', 'type' => 'select', 'options' => ['uuid4' => 'UUID v4 (Random)', 'uuid7' => 'UUID v7 (Time-Sorted)', 'ulid' => 'ULID (26-char Lexicographic)'], 'default' => 'uuid4', 'col' => 5],
            ['name' => 'count', 'label' => 'Quantity (1–100)', 'type' => 'number', 'default' => 5, 'min' => 1, 'max' => 100, 'col' => 4, 'required' => true],
            ['name' => 'uppercase', 'label' => 'Uppercase Output', 'type' => 'checkbox', 'default' => false, 'col' => 3],
        ];
    }

    protected function rules(): array
    {
        return [
            'format' => ['required', 'in:uuid4,uuid7,ulid'],
            'count' => ['required', 'integer', 'min:1', 'max:100'],
            'uppercase' => ['nullable', 'boolean'],
        ];
    }

    public function execute(array $input): array
    {
        $ids = [];
        for ($i = 0; $i < (int) $input['count']; $i++) {
            $id = match ($input['format']) {
                'uuid7' => (string) Str::uuid7(),
                'ulid' => (string) Str::ulid(),
                default => (string) Str::uuid(),
            };
            $ids[] = ! empty($input['uppercase']) ? strtoupper($id) : strtolower($id);
        }

        return ['format' => $input['format'], 'count' => count($ids), 'ids' => $ids];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Format', 'value' => strtoupper($result['format']), 'accent' => 'primary'],
                ['label' => 'Generated', 'value' => (string) $result['count'].' IDs', 'accent' => 'success'],
            ],
            'code_output' => [
                'label' => 'Generated Identifiers',
                'language' => 'text',
                'content' => implode("\n", $result['ids']),
            ],
        ];
    }
}
