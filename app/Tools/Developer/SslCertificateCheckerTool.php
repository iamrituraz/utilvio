<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class SslCertificateCheckerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'ssl-certificate-checker';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'SSL & TLS Certificate Checker',
            'short_description' => 'Decode X.509 PEM certificates or inspect live public TLS endpoints for issuer, SANs, expiration days, and key details.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'lock',
            'calculation_config' => ['fair_use_key' => 'url_scan'],
            'methodology' => 'Parses X.509 certificate extensions via PHP openssl_x509_parse. Live host checks enforce public-IP SSRF protection and a 5-second TLS handshake timeout.',
            'example_input' => ['mode' => 'host', 'host' => 'example.com', 'pem_cert' => ''],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'mode', 'label' => 'Inspection Mode', 'type' => 'select', 'options' => ['host' => 'Check Public HTTPS Host', 'pem' => 'Decode Pasted X.509 PEM Certificate'], 'default' => 'pem', 'col' => 4],
            ['name' => 'host', 'label' => 'Public Hostname (for Host mode)', 'type' => 'text', 'default' => '', 'col' => 8, 'placeholder' => 'e.g. laravel.com'],
            ['name' => 'pem_cert', 'label' => 'PEM Certificate (for PEM mode)', 'type' => 'textarea', 'rows' => 5, 'default' => '', 'col' => 12, 'placeholder' => '-----BEGIN CERTIFICATE----- ...'],
        ];
    }

    protected function rules(): array
    {
        return [
            'mode' => ['required', 'in:host,pem'],
            'host' => ['required_if:mode,host', 'nullable', 'string', 'max:255'],
            'pem_cert' => ['required_if:mode,pem', 'nullable', 'string', 'max:32000'],
        ];
    }

    public function execute(array $input): array
    {
        if ($input['mode'] === 'pem') {
            $parsed = @openssl_x509_parse((string) $input['pem_cert']);
            if (! is_array($parsed)) {
                return ['valid' => false, 'error' => 'Unable to parse PEM certificate. Ensure BEGIN/END CERTIFICATE headers are intact.'];
            }

            return $this->extractDetails($parsed);
        }

        $host = strtolower(trim((string) $input['host']));
        $host = preg_replace('/^https?:\/\//', '', $host) ?? $host;
        $host = explode('/', $host)[0];

        if (! preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $host)) {
            return ['valid' => false, 'error' => 'Please enter a valid public domain name.'];
        }

        $resolvedIp = gethostbyname($host);
        if ($resolvedIp === $host || ! filter_var($resolvedIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return ['valid' => false, 'error' => 'Target host cannot resolve to a private or reserved IP address.'];
        }

        $ctx = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => false, 'verify_peer_name' => false]]);
        $client = @stream_socket_client("ssl://{$host}:443", $errno, $errstr, 5, STREAM_CLIENT_CONNECT, $ctx);
        if (! $client) {
            return ['valid' => false, 'error' => "TLS connection failed: {$errstr}"];
        }

        $params = stream_context_get_params($client);
        fclose($client);
        $cert = $params['options']['ssl']['peer_certificate'] ?? null;
        $parsed = $cert ? @openssl_x509_parse($cert) : false;

        if (! is_array($parsed)) {
            return ['valid' => false, 'error' => 'Connected, but failed to parse peer certificate.'];
        }

        return $this->extractDetails($parsed);
    }

    public function formatOutput(array $result): array
    {
        if (! $result['valid']) {
            return ['summary' => [['label' => 'TLS Status', 'value' => 'Error', 'accent' => 'danger']], 'warnings' => [$result['error']]];
        }

        return [
            'summary' => [
                ['label' => 'Subject CN', 'value' => $result['subject'], 'accent' => 'primary'],
                ['label' => 'Issuer', 'value' => $result['issuer'], 'accent' => 'body'],
                ['label' => 'Days Remaining', 'value' => (string) $result['days_remaining'], 'accent' => $result['days_remaining'] > 14 ? 'success' : 'danger'],
                ['label' => 'Valid Until', 'value' => $result['valid_to'], 'accent' => 'body'],
            ],
            'notes' => $result['sans'] !== '' ? ['SANs: '.$result['sans']] : [],
        ];
    }

    private function extractDetails(array $parsed): array
    {
        $validToTs = (int) ($parsed['validTo_time_t'] ?? 0);
        $daysLeft = (int) floor(($validToTs - time()) / 86400);

        return [
            'valid' => true,
            'subject' => (string) ($parsed['subject']['CN'] ?? 'Unknown'),
            'issuer' => (string) ($parsed['issuer']['O'] ?? $parsed['issuer']['CN'] ?? 'Unknown'),
            'valid_from' => isset($parsed['validFrom_time_t']) ? gmdate('Y-m-d', (int) $parsed['validFrom_time_t']) : 'Unknown',
            'valid_to' => $validToTs > 0 ? gmdate('Y-m-d', $validToTs) : 'Unknown',
            'days_remaining' => $daysLeft,
            'sans' => (string) ($parsed['extensions']['subjectAltName'] ?? ''),
        ];
    }
}
