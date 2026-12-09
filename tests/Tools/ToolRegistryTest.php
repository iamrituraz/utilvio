<?php

namespace Tests\Tools;

use App\Models\Category;
use App\Models\Tool;
use App\Services\ToolRegistry\ToolRegistry;
use App\Tools\AbstractTool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use stdClass;
use Tests\TestCase;

class SampleUnitTool extends AbstractTool
{
    public function getSlug(): string
    {
        return 'sample-registry-check';
    }

    public function getMetadata(): array
    {
        return [
            'name' => 'Sample Registry Check',
            'short_description' => 'Verifies ToolRegistry execution pipeline.',
            'category' => 'ai-tools',
            'tool_type' => 'calculator',
            'icon' => 'calculator',
        ];
    }

    public function getInputSchema(): array
    {
        return [
            ['name' => 'amount', 'label' => 'Amount', 'type' => 'number', 'default' => 10],
        ];
    }

    protected function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function execute(array $input): array
    {
        return ['doubled' => (float) $input['amount'] * 2];
    }
}

class ToolRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_registry_registers_resolves_and_runs_tool(): void
    {
        $registry = app(ToolRegistry::class);
        $registry->register('sample-registry-check', SampleUnitTool::class);

        $this->assertTrue($registry->has('sample-registry-check'));
        $tool = $registry->resolve('sample-registry-check');
        $result = $tool->safeRun(['amount' => 25]);

        $this->assertTrue($result['success']);
        $this->assertSame(50.0, $result['data']['doubled']);
    }

    public function test_registry_rejects_invalid_service_class(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $registry = app(ToolRegistry::class);
        $registry->register('invalid', stdClass::class);
    }

    public function test_tool_validation_rejects_negative_invalid_input(): void
    {
        $this->expectException(ValidationException::class);
        $tool = new SampleUnitTool;
        $tool->safeRun(['amount' => -5]);
    }

    public function test_sync_to_database_creates_and_updates_without_overwriting_seo(): void
    {
        Category::query()->create([
            'name' => 'AI & LLM Tools',
            'slug' => 'ai-tools',
            'icon' => 'bot',
            'status' => 'active',
        ]);

        $registry = app(ToolRegistry::class);
        $registry->register('sample-registry-check', SampleUnitTool::class);

        $count = $registry->syncToDatabase();
        $this->assertGreaterThanOrEqual(1, $count);

        $tool = Tool::query()->where('slug', 'sample-registry-check')->firstOrFail();
        $tool->update(['meta_title' => 'Custom Admin SEO Title']);

        $registry->syncToDatabase();
        $this->assertSame('Custom Admin SEO Title', $tool->fresh()->meta_title);
    }
}
