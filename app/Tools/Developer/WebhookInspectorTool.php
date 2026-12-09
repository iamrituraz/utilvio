<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class WebhookInspectorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'webhook-inspector';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Webhook Payload Inspector & HMAC Verifier',
            'short_description' => 'Inspect webhook JSON payloads, detect event keys, and verify HMAC-SHA256/SHA512 signatures without logging secrets.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'webhook',
            'is_sensitive_dev_tool' => true,
            'methodology' => 'Computes HMAC signatures using constant-time hash_equals comparison against raw payload bytes and parses nested webhook event structures.',
            'example_input' => [
                'payload' => '{"id":"evt_123","type":"invoice.paid","data":{"amount":4900,"currency":"usd"}}',
                'algorithm' => 'sha256',
                'secret' => 'whsec_test_secret',
                'provided_signature' => '',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'payload', 'label' => 'Raw Webhook Payload (exact bytes)', 'type' => 'textarea', 'rows' => 6, 'default' => '{"event":"order.created","id":101}', 'col' => 12, 'required' => true],
            ['name' => 'algorithm', 'label' => 'HMAC Algorithm', 'type' => 'select', 'options' => ['sha256' => 'HMAC-SHA256 (GitHub / Shopify / Stripe)', 'sha512' => 'HMAC-SHA512', 'sha1' => 'HMAC-SHA1 (Legacy)'], 'default' => 'sha256', 'col' => 4],
            ['name' => 'secret', 'label' => 'Signing Secret (never logged)', 'type' => 'text', 'default' => '', 'col' => 4, 'placeholder' => 'Optional secret to compute/verify HMAC'],
            ['name' => 'provided_signature', 'label' => 'Provided Signature Header', 'type' => 'text', 'default' => '', 'col' => 4, 'placeholder' => 'Optional hex or sha256=... signature'],
        ];
    }

    protected function rules(): array
    {
        return [
            'payload' => ['required', 'string', 'max:500000'],
            'algorithm' => ['required', 'in:sha256,sha512,sha1'],
            'secret' => ['nullable', 'string', 'max:1000'],
            'provided_signature' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function execute(array $input): array
    {
        $raw = $input['payload'];
        $decoded = json_decode($raw, true);
        $isJson = json_last_error() === JSON_ERROR_NONE && is_array($decoded);

        $computed = null;
        $verified = null;
        $secret = (string) ($input['secret'] ?? '');

        if ($secret !== '') {
            $computed = hash_hmac($input['algorithm'], $raw, $secret);
            $provided = trim((string) ($input['provided_signature'] ?? ''));
            if ($provided !== '') {
                $normalizedProvided = preg_replace('/^sha(1|256|512)=/i', '', $provided) ?? $provided;
                $verified = hash_equals(strtolower($computed), strtolower(trim($normalizedProvided)));
            }
        }

        return [
            'is_json' => $isJson,
            'byte_length' => strlen($raw),
            'event_type' => $isJson ? ($decoded['type'] ?? $decoded['event'] ?? 'Unknown') : 'Raw Text',
            'algorithm' => strtoupper($input['algorithm']),
            'computed_hmac' => $computed,
            'signature_verified' => $verified,
            'pretty_payload' => $isJson ? json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : $raw,
        ];
    }

    public function formatOutput(array $result): array
    {
        $sigStatus = match ($result['signature_verified']) {
            true => 'Verified Match',
            false => 'Signature Mismatch',
            default => $result['computed_hmac'] ? 'Computed (No Header Provided)' : 'Not Checked',
        };

        $sigAccent = match ($result['signature_verified']) {
            true => 'success',
            false => 'danger',
            default => 'body',
        };

        return [
            'summary' => [
                ['label' => 'Payload Format', 'value' => $result['is_json'] ? 'Valid JSON' : 'Plain / Form', 'accent' => $result['is_json'] ? 'success' : 'warning'],
                ['label' => 'Detected Event', 'value' => (string) $result['event_type'], 'accent' => 'primary'],
                ['label' => 'Payload Bytes', 'value' => number_format($result['byte_length']), 'accent' => 'body'],
                ['label' => 'HMAC Status', 'value' => $sigStatus, 'accent' => $sigAccent],
            ],
            'code_output' => [
                'label' => $result['computed_hmac'] ? "Computed {$result['algorithm']} Signature & Payload" : 'Parsed Payload',
                'language' => 'json',
                'content' => ($result['computed_hmac'] ? "// Computed HMAC ({$result['algorithm']}): {$result['computed_hmac']}\n\n" : '').$result['pretty_payload'],
            ],
            'notes' => [
                'Secrets and raw payloads are processed in memory and never stored in usage logs or audit records.',
            ],
        ];
    }
}
