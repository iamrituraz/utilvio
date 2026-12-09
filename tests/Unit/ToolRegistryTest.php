<?php

namespace Tests\Unit;

use App\Services\ToolRegistry\ToolRegistry;
use Tests\TestCase;

class ToolRegistryTest extends TestCase
{
    public function test_tool_registry_contains_100_plus_tools_with_valid_metadata(): void
    {
        $registry = $this->app->make(ToolRegistry::class);
        $all = $registry->all();

        $this->assertGreaterThanOrEqual(100, count($all));

        foreach ($all as $slug => $tool) {
            $meta = $tool->getMetadata();
            $this->assertNotEmpty($slug);
            $this->assertArrayHasKey('name', $meta);
            $this->assertArrayHasKey('short_description', $meta);
            $this->assertIsArray($tool->getInputSchema());
        }
    }
}
