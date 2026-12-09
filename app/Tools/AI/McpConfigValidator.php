<?php

namespace App\Tools\AI;

use App\Tools\AbstractTool;

class McpConfigValidator extends AbstractTool
{
    public function getSlug(): string
    {
        return 'mcp-config-validator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'MCP Configuration Validator',
            'short_description' => 'Validate Model Context Protocol (mcpServers) JSON configurations for transport, commands, URLs, and hardcoded secret leaks.',
            'category' => 'ai-tools',
            'tool_type' => 'ai_tool',
            'icon' => 'plug',
            'is_sensitive_dev_tool' => true,
            'methodology' => 'Validates mcpServers JSON objects, verifies stdio command/args or HTTP/SSE url transport properties, and flags hardcoded credentials inside env blocks.',
            'example_input' => [
                'config_json' => '{"mcpServers":{"filesystem":{"command":"npx","args":["-y","@modelcontextprotocol/server-filesystem","/workspace"]},"github":{"url":"https://api.githubcopilot.com/mcp/","env":{"GITHUB_TOKEN":"ghp_example_hardcoded"}}}}',
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'config_json', 'label' => 'MCP Config JSON', 'type' => 'textarea', 'rows' => 8, 'default' => '{"mcpServers":{"local":{"command":"php","args":["artisan","mcp:start"]}}}', 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return [
            'config_json' => ['required', 'string', 'max:200000'],
        ];
    }

    public function execute(array $input): array
    {
        $data = json_decode($input['config_json'], true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($data)) {
            return ['valid' => false, 'servers' => [], 'findings' => [['server' => 'root', 'level' => 'error', 'msg' => 'Invalid JSON syntax: '.json_last_error_msg()]]];
        }

        $servers = $data['mcpServers'] ?? ($data['servers'] ?? null);
        if (! is_array($servers) || $servers === []) {
            return ['valid' => false, 'servers' => [], 'findings' => [['server' => 'root', 'level' => 'error', 'msg' => 'Missing non-empty "mcpServers" (or "servers") object.']]];
        }

        $findings = [];
        $serverSummary = [];

        foreach ($servers as $name => $cfg) {
            if (! is_array($cfg)) {
                $findings[] = ['server' => (string) $name, 'level' => 'error', 'msg' => 'Server definition must be an object.'];

                continue;
            }

            $hasCommand = ! empty($cfg['command']) && is_string($cfg['command']);
            $hasUrl = ! empty($cfg['url']) && is_string($cfg['url']);

            if (! $hasCommand && ! $hasUrl) {
                $findings[] = ['server' => (string) $name, 'level' => 'error', 'msg' => 'Must define either "command" (stdio) or "url" (SSE/Streamable HTTP).'];
            }

            if ($hasUrl && ! filter_var($cfg['url'], FILTER_VALIDATE_URL)) {
                $findings[] = ['server' => (string) $name, 'level' => 'error', 'msg' => 'Invalid MCP server URL.'];
            }

            if (isset($cfg['args']) && ! is_array($cfg['args'])) {
                $findings[] = ['server' => (string) $name, 'level' => 'error', 'msg' => '"args" must be an array of strings.'];
            }

            if (! empty($cfg['env']) && is_array($cfg['env'])) {
                foreach ($cfg['env'] as $envKey => $envVal) {
                    $strVal = (string) $envVal;
                    if ($strVal !== '' && ! str_starts_with($strVal, '${') && preg_match('/(TOKEN|SECRET|KEY|PASSWORD)/i', (string) $envKey)) {
                        $findings[] = ['server' => (string) $name, 'level' => 'warning', 'msg' => "Env '{$envKey}' appears hardcoded. Prefer \${ENV_VAR} interpolation."];
                    }
                }
            }

            $serverSummary[] = [
                'name' => (string) $name,
                'transport' => $hasUrl ? 'HTTP/SSE' : ($hasCommand ? 'stdio' : 'Unknown'),
                'target' => $hasUrl ? $cfg['url'] : ($cfg['command'] ?? '—'),
            ];
        }

        $errors = count(array_filter($findings, fn ($f) => $f['level'] === 'error'));

        return [
            'valid' => $errors === 0,
            'server_count' => count($serverSummary),
            'error_count' => $errors,
            'servers' => $serverSummary,
            'findings' => $findings,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Validation', 'value' => $result['valid'] ? 'Valid MCP Config' : 'Errors Found', 'accent' => $result['valid'] ? 'success' : 'danger'],
                ['label' => 'Servers Configured', 'value' => (string) ($result['server_count'] ?? 0), 'accent' => 'primary'],
                ['label' => 'Findings', 'value' => (string) count($result['findings']), 'accent' => count($result['findings']) > 0 ? 'warning' : 'success'],
            ],
            'table' => [
                'title' => 'Server & Diagnostic Summary',
                'headers' => ['Server', 'Level / Transport', 'Details'],
                'rows' => array_merge(
                    array_map(fn ($s) => [$s['name'], $s['transport'], $s['target']], $result['servers']),
                    array_map(fn ($f) => [$f['server'], strtoupper($f['level']), $f['msg']], $result['findings'])
                ),
            ],
        ];
    }
}
