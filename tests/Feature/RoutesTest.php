<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PageDiscoveryService;
use Tests\TestCase;

class RoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_discovered_public_routes_return_200(): void
    {
        $discovery = new PageDiscoveryService;
        $publicPages = $discovery->eligibleBrowserPages('none');

        $tested = 0;
        foreach ($publicPages as $page) {
            if (in_array($page['category'], ['homepage', 'tool_directory', 'category', 'public', 'auth', 'blog'], true) && ! str_contains($page['url'], '{')) {
                $response = $this->get($page['url']);
                $response->assertStatus(200, "Failed route: {$page['url']}");
                $tested++;
            }
        }

        $this->assertGreaterThanOrEqual(15, $tested);
    }
}
