<?php

namespace App\Tools\Utilities;

use App\Tools\AbstractTool;

class Base64EncoderDecoderTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'base64-encoder-decoder';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Base64 Encoder & Decoder',
            'short_description' => 'Encode or decode standard and URL-safe Base64 strings with UTF-8 validation and byte size metrics.',
            'category' => 'productivity-utilities',
            'tool_type' => 'utility',
            'icon' => 'binary',
            'is_popular' => true,
            'is_sensitive_dev_tool' => true,
            'methodology' => 'Uses PHP base64_encode/base64_decode in strict mode, supporting standard (+/) and URL-safe (-_ without padding) RFC 4648 variants.',
            'example_input' => ['action' => 'encode', 'variant' => 'standard', 'text' => 'Every Days Tool Free Platform 2026!'],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'action', 'label' => 'Action', 'type' => 'select', 'options' => ['encode' => 'Encode to Base64', 'decode' => 'Decode from Base64'], 'default' => 'encode', 'col' => 6],
            ['name' => 'variant', 'label' => 'Variant', 'type' => 'select', 'options' => ['standard' => 'Standard Base64', 'url_safe' => 'URL-Safe Base64 (-_)'], 'default' => 'standard', 'col' => 6],
            ['name' => 'text', 'label' => 'Input String', 'type' => 'textarea', 'rows' => 5, 'default' => 'Hello Every Days Tool!', 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'action' => ['required', 'in:encode,decode'],
            'variant' => ['required', 'in:standard,url_safe'],
            'text' => ['required', 'string', 'max:500000'],
        ];
    }

    public function execute(array $input): array
    {
        $raw = $input['text'];

        if ($input['action'] === 'encode') {
            $out = base64_encode($raw);
            if ($input['variant'] === 'url_safe') {
                $out = rtrim(strtr($out, '+/', '-_'), '=');
            }

            return ['valid' => true, 'output' => $out, 'in_bytes' => strlen($raw), 'out_bytes' => strlen($out)];
        }

        $normalized = trim($raw);
        if ($input['variant'] === 'url_safe') {
            $normalized = strtr($normalized, '-_', '+/');
            $rem = strlen($normalized) % 4;
            if ($rem > 0) {
                $normalized .= str_repeat('=', 4 - $rem);
            }
        }

        $decoded = base64_decode($normalized, true);
        if ($decoded === false) {
            return ['valid' => false, 'error' => 'Invalid Base64 input string.', 'output' => '', 'in_bytes' => strlen($raw), 'out_bytes' => 0];
        }

        return ['valid' => true, 'output' => $decoded, 'in_bytes' => strlen($raw), 'out_bytes' => strlen($decoded)];
    }

    public function formatOutput(array $result): array
    {
        if (! $result['valid']) {
            return ['summary' => [['label' => 'Status', 'value' => 'Decode Error', 'accent' => 'danger']], 'warnings' => [$result['error']]];
        }

        return [
            'summary' => [
                ['label' => 'Input Size', 'value' => number_format($result['in_bytes']).' bytes', 'accent' => 'body'],
                ['label' => 'Output Size', 'value' => number_format($result['out_bytes']).' bytes', 'accent' => 'primary'],
            ],
            'code_output' => ['label' => 'Result', 'language' => 'text', 'content' => $result['output']],
        ];
    }
}
