<?php

namespace App\Tools\Developer;

use App\Tools\AbstractTool;

class PlaywrightTestGeneratorTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'playwright-test-generator';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Playwright E2E Test Generator',
            'short_description' => 'Generate clean Playwright TypeScript/JavaScript E2E test specs from declarative page actions and assertions.',
            'category' => 'developer-tools',
            'tool_type' => 'developer_utility',
            'icon' => 'test-tube-2',
            'methodology' => 'Converts structured step definitions (goto, fill, click, expect_text, expect_url) into idiomatic Playwright test() blocks using accessible locators.',
            'example_input' => [
                'test_name' => 'user can calculate GST on public tool page',
                'base_url' => 'http://127.0.0.1:8000',
                'steps' => "goto:/tools/gst-calculator\nfill:#input_amount:1000\nclick:button[type='submit']\nexpect_text:1,180.00",
            ],
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'test_name', 'label' => 'Test Case Title', 'type' => 'text', 'default' => 'homepage loads and searches tools', 'col' => 6, 'required' => true],
            ['name' => 'base_url', 'label' => 'Base URL', 'type' => 'url', 'default' => 'http://127.0.0.1:8000', 'col' => 6, 'required' => true],
            ['name' => 'steps', 'label' => 'Steps (action:target[:value] per line)', 'type' => 'textarea', 'rows' => 6, 'default' => "goto:/\nexpect_text:100+ Free Online Tools\nclick:a[href='/tools']", 'col' => 12, 'required' => true, 'help' => 'Actions: goto, click, fill, expect_text, expect_url'],
        ];
    }

    protected function rules(): array
    {
        return [
            'test_name' => ['required', 'string', 'max:160'],
            'base_url' => ['required', 'url', 'max:300'],
            'steps' => ['required', 'string', 'max:20000'],
        ];
    }

    public function execute(array $input): array
    {
        $baseUrl = rtrim($input['base_url'], '/');
        $lines = preg_split('/\r\n|\r|\n/', trim($input['steps'])) ?: [];
        $body = [];

        foreach ($lines as $raw) {
            $raw = trim($raw);
            if ($raw === '') {
                continue;
            }
            $parts = explode(':', $raw, 3);
            $action = strtolower(trim($parts[0]));
            $target = trim($parts[1] ?? '');
            $val = trim($parts[2] ?? '');

            $body[] = match ($action) {
                'goto' => "  await page.goto('{$baseUrl}".(str_starts_with($target, '/') ? $target : "/{$target}")."');",
                'click' => "  await page.locator('".addslashes($target)."').click();",
                'fill' => "  await page.locator('".addslashes($target)."').fill('".addslashes($val)."');",
                'expect_text' => "  await expect(page.locator('body')).toContainText('".addslashes($target)."');",
                'expect_url' => '  await expect(page).toHaveURL(/'.addslashes($target).'/);',
                default => "  // Unknown step: {$raw}",
            };
        }

        $code = "import { test, expect } from '@playwright/test';\n\n"
            ."test('".addslashes($input['test_name'])."', async ({ page }) => {\n"
            .implode("\n", $body)
            ."\n});";

        return [
            'step_count' => count($body),
            'code' => $code,
        ];
    }

    public function formatOutput(array $result): array
    {
        return [
            'summary' => [
                ['label' => 'Steps Compiled', 'value' => (string) $result['step_count'], 'accent' => 'primary'],
                ['label' => 'Target Runner', 'value' => 'Playwright Test (.spec.ts)', 'accent' => 'success'],
            ],
            'code_output' => [
                'label' => 'Playwright Spec',
                'language' => 'typescript',
                'content' => $result['code'],
            ],
        ];
    }
}
