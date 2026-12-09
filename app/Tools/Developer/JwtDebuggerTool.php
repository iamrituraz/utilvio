<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class JwtDebuggerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'jwt-debugger';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'JWT, OAuth & SAML Token Debugger',
            'short_description' => 'Decode JWT headers, claims, and expiration timestamps, with optional local HS256/HS384/HS512 signature verification.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'key-round',
            'is_popular' => true,
            'is_sensitive_dev_tool' => true,
            'methodology' => 'Base64URL-decodes JWT segments independently from cryptographic signature verification. Decoding alone never proves authenticity; provide an HMAC secret to verify HS256/HS384/HS512 signatures.',
            'example_input' => [
                'token' => 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiIxMjM0NTY3ODkwIiwibmFtZSI6IkFkYSBMb3ZlbGFjZSIsImlhdCI6MTUxNjIzOTAyMn0.SflKxwRJSMeKKF2QT4fwpMeJf36POk6yJV_adQssw5c',
                'hmac_secret' => '',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'token', 'label' => 'JWT Token (header.payload.signature)', 'type' => 'textarea', 'rows' => 4, 'default' => '', 'col' => 12, 'required' => true],
            ['name' => 'hmac_secret', 'label' => 'HMAC Secret (Optional — for HS256/384/512 verification only, never logged)', 'type' => 'text', 'default' => '', 'col' => 12],
        ];
    }

    protected function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:50000'],
            'hmac_secret' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function execute(array $input): array
    {
        $parts = explode('.', trim($input['token']));
        if (count($parts) !== 3) {
            return ['valid_structure' => false, 'error' => 'JWT must contain exactly 3 dot-separated segments.'];
        }

        $header = json_decode($this->base64UrlDecode($parts[0]), true);
        $payload = json_decode($this->base64UrlDecode($parts[1]), true);

        if (! is_array($header) || ! is_array($payload)) {
            return ['valid_structure' => false, 'error' => 'Unable to decode JWT JSON header or payload.'];
        }

        $alg = strtoupper((string) ($header['alg'] ?? 'NONE'));
        $secret = (string) ($input['hmac_secret'] ?? '');
        $sigStatus = 'Decoded Only (Signature Not Verified)';

        if ($secret !== '' && in_array($alg, ['HS256', 'HS384', 'HS512'], true)) {
            $hashAlg = match ($alg) {
                'HS384' => 'sha384',
                'HS512' => 'sha512',
                default => 'sha256',
            };
            $expected = $this->base64UrlEncode(hash_hmac($hashAlg, $parts[0].'.'.$parts[1], $secret, true));
            $sigStatus = hash_equals($expected, $parts[2]) ? 'Cryptographically Verified' : 'Invalid Signature';
        } elseif ($secret !== '') {
            $sigStatus = "Algorithm {$alg} requires asymmetric public key (not HMAC)";
        }

        $isExpired = isset($payload['exp']) && is_numeric($payload['exp']) ? (int) $payload['exp'] < time() : null;

        return [
            'valid_structure' => true,
            'algorithm' => $alg,
            'signature_status' => $sigStatus,
            'is_expired' => $isExpired,
            'header' => $header,
            'payload' => $payload,
        ];
    }

    public function formatOutput(array $result): array
    {
        if (! $result['valid_structure']) {
            return [
                'summary' => [['label' => 'JWT Status', 'value' => 'Malformed Token', 'accent' => 'danger']],
                'warnings' => [$result['error']],
            ];
        }

        $expLabel = match ($result['is_expired']) {
            true => 'Expired',
            false => 'Not Expired',
            default => 'No exp claim',
        };

        return [
            'summary' => [
                ['label' => 'Algorithm', 'value' => $result['algorithm'], 'accent' => 'primary'],
                ['label' => 'Verification', 'value' => $result['signature_status'], 'accent' => str_contains($result['signature_status'], 'Verified') && ! str_contains($result['signature_status'], 'Not') ? 'success' : 'warning'],
                ['label' => 'Expiration', 'value' => $expLabel, 'accent' => $result['is_expired'] ? 'danger' : 'success'],
            ],
            'code_output' => [
                'label' => 'Decoded Header & Payload',
                'language' => 'json',
                'content' => json_encode(['header' => $result['header'], 'payload' => $result['payload']], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            ],
            'notes' => [
                'Security Note: Decoding a JWT reads base64url claims without verifying authenticity. Only trust claims after cryptographic signature verification.',
            ],
        ];
    }

    private function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return (string) base64_decode(strtr($data, '-_', '+/'), true);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
