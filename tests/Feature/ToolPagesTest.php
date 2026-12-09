<?php

namespace Tests\Feature;

use App\Models\Tool;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ToolPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_published_tool_pages_render_workspace_sections(): void
    {
        $tools = Tool::query()->published()->get();
        $this->assertGreaterThanOrEqual(100, $tools->count());

        foreach ($tools->take(20) as $tool) {
            $this->get('/tools/'.$tool->slug)
                ->assertStatus(200)
                ->assertSee($tool->name)
                ->assertSee('100% Free')
                ->assertSee('Related Tools');
        }
    }
}
