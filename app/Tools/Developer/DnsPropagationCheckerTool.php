<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class DnsPropagationCheckerTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'dns-propagation-checker';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'DNS Propagation & Record Checker',
            'short_description' => 'Query live A, AAAA, MX, TXT, CNAME, and NS DNS records for any public domain via PHP DNS resolver.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'network',
            'calculation_config' => ['fair_use_key' => 'url_scan'],
            'methodology' => 'Uses PHP dns_get_record() with strict domain syntax validation to inspect live DNS records and TTL values.',
            'example_input' => ['domain' => 'example.com', 'record_type' => 'ALL'],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'domain', 'label' => 'Domain Name', 'type' => 'text', 'default' => 'example.com', 'col' => 8, 'required' => true],
            ['name' => 'record_type', 'label' => 'Record Type', 'type' => 'select', 'options' => ['ALL' => 'All (A, AAAA, MX, TXT, NS)', 'A' => 'A (IPv4)', 'AAAA' => 'AAAA (IPv6)', 'MX' => 'MX (Mail)', 'TXT' => 'TXT (SPF/DKIM)', 'CNAME' => 'CNAME', 'NS' => 'NS'], 'default' => 'ALL', 'col' => 4],
        ];
    }

    protected function rules(): array
    {
        return [
            'domain' => ['required', 'string', 'max:253', 'regex:/^(?:[a-zA-Z0-9-]+\.)+[a-zA-Z]{2,}$/'],
            'record_type' => ['required', 'in:ALL,A,AAAA,MX,TXT,CNAME,NS'],
        ];
    }

    public function execute(array $input): array
    {
        $domain = strtolower(trim($input['domain']));
        $typeFlag = match ($input['record_type']) {
            'A' => DNS_A,
            'AAAA' => DNS_AAAA,
            'MX' => DNS_MX,
            'TXT' => DNS_TXT,
            'CNAME' => DNS_CNAME,
            'NS' => DNS_NS,
            default => DNS_A | DNS_AAAA | DNS_MX | DNS_TXT | DNS_NS,
        };

        $records = @dns_get_record($domain, $typeFlag);
        if (! is_array($records)) {
            $records = [];
        }

        $rows = [];
        foreach ($records as $r) {
            $val = $r['ip'] ?? $r['ipv6'] ?? $r['target'] ?? $r['txt'] ?? json_encode($r);
            if (isset($r['pri'])) {
                $val = "[pri {$r['pri']}] {$val}";
            }
            $rows[] = [$r['type'] ?? 'DNS', (string) $val, (string) ($r['ttl'] ?? '—').'s'];
        }

        return [
            'domain' => $domain,
            'record_count' => count($rows),
            'records' => $rows,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Domain', 'value' => $result['domain'], 'accent' => 'primary'],
                ['label' => 'Records Returned', 'value' => (string) $result['record_count'], 'accent' => $result['record_count'] > 0 ? 'success' : 'warning'],
            ],
            'table' => [
                'title' => 'DNS Records',
                'headers' => ['Type', 'Value / Target', 'TTL'],
                'rows' => $result['records'] !== [] ? $result['records'] : [['—', 'No records returned (or offline resolver)', '—']],
            ],
        ];
    }
}
