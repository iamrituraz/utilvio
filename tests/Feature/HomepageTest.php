<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_homepage_contains_every_days_tool_sections_and_free_first_ctas(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('Every Days Tool')
            ->assertSee('Every Tool You Need,')
            ->assertSee('Every Day.')
            ->assertSee('Explore Tool Categories')
            ->assertSee('Popular Tools')
            ->assertSee('Explore All Tools')
            ->assertSee('Browse Categories')
            ->assertDontSee('ToolNest')
            ->assertDontSee('ToolForge')
            ->assertDontSee('Upgrade to Pro')
            ->assertDontSee('Pricing Plans');
    }
}
