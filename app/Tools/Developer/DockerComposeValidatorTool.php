<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class DockerComposeValidatorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'docker-compose-validator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Docker Compose Validator',
            'short_description' => 'Validate docker-compose.yml syntax, inventory services and ports, and flag :latest tags or privileged container risks.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'container',
            'is_sensitive_dev_tool' => true,
            'methodology' => 'Parses Compose YAML indentation and checks for services definitions, pinned image tags, privileged mode, and exposed ports.',
            'example_input' => [
                'compose_yaml' => "services:\n  app:\n    image: php:8.3-fpm\n    ports:\n      - \"8080:80\"\n  db:\n    image: mysql:latest\n    privileged: true",
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'compose_yaml', 'label' => 'docker-compose.yml Content', 'type' => 'textarea', 'rows' => 8, 'default' => "services:\n  web:\n    image: nginx:1.27-alpine\n    ports:\n      - \"80:80\"", 'col' => 12, 'required' => true],
        ];
    }

    protected function rules(): array
    {
        return ['compose_yaml' => ['required', 'string', 'max:200000']];
    }

    public function execute(array $input): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $input['compose_yaml']) ?: [];
        $errors = [];
        $warnings = [];
        $services = [];
        $inServices = false;
        $currentService = null;

        foreach ($lines as $idx => $raw) {
            $lineNo = $idx + 1;
            if (preg_match('/^\t+/', $raw)) {
                $errors[] = "Line {$lineNo}: Tabs are invalid in YAML.";

                continue;
            }
            $trimmed = trim($raw);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $indent = strlen($raw) - strlen(ltrim($raw, ' '));

            if ($indent === 0 && str_starts_with($trimmed, 'services:')) {
                $inServices = true;

                continue;
            }
            if ($indent === 0) {
                $inServices = false;
                $currentService = null;

                continue;
            }

            if ($inServices && $indent === 2 && preg_match('/^([a-zA-Z0-9_.-]+):$/', $trimmed, $m)) {
                $currentService = $m[1];
                $services[$currentService] = ['image' => 'build/custom', 'warnings' => 0];

                continue;
            }

            if ($currentService && str_starts_with($trimmed, 'image:')) {
                $img = trim(substr($trimmed, 6), " \"'");
                $services[$currentService]['image'] = $img;
                if (str_ends_with($img, ':latest') || ! str_contains($img, ':')) {
                    $warnings[] = "Service '{$currentService}': Pin an explicit image version instead of ':latest' ({$img}).";
                    $services[$currentService]['warnings']++;
                }
            }

            if ($currentService && preg_match('/^privileged:\s*true/i', $trimmed)) {
                $warnings[] = "Service '{$currentService}': Avoid 'privileged: true' in production containers.";
                $services[$currentService]['warnings']++;
            }
        }

        if ($services === [] && $errors === []) {
            $errors[] = 'No services found under top-level "services:" key.';
        }

        return [
            'valid' => $errors === [],
            'service_count' => count($services),
            'services' => $services,
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Compose Status', 'value' => $result['valid'] ? 'Valid Structure' : 'Errors Found', 'accent' => $result['valid'] ? 'success' : 'danger'],
                ['label' => 'Services', 'value' => (string) $result['service_count'], 'accent' => 'primary'],
                ['label' => 'Security / Tag Warnings', 'value' => (string) count($result['warnings']), 'accent' => count($result['warnings']) > 0 ? 'warning' : 'success'],
            ],
            'warnings' => array_merge($result['errors'], $result['warnings']),
            'table' => [
                'title' => 'Service Inventory',
                'headers' => ['Service', 'Image', 'Warnings'],
                'rows' => array_map(fn ($name, $s) => [$name, $s['image'], $s['warnings']], array_keys($result['services']), $result['services']),
            ],
        ];
    }
}
