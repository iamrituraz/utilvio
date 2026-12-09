<?php

namespace Tests\Unit;

use Tests\Support\PageDiscoveryService;
use Tests\TestCase;

class PageDiscoveryTest extends TestCase
{
    public function test_page_discovery_service_discovers_and_classifies_routes(): void
    {
        $service = new PageDiscoveryService;
        $routes = $service->discoverAll(false);

        $this->assertNotEmpty($routes);

        $urls = array_column($routes, 'url');
        $this->assertContains('/', $urls);
        $this->assertContains('/tools', $urls);
        $this->assertContains('/categories', $urls);
        $this->assertContains('/login', $urls);

        $apiRoutes = array_filter($routes, fn (array $r) => $r['category'] === 'api');
        foreach ($apiRoutes as $apiRoute) {
            $this->assertFalse($apiRoute['eligible_for_browser']);
        }

        $adminRoutes = array_filter($routes, fn (array $r) => $r['category'] === 'admin');
        foreach ($adminRoutes as $adminRoute) {
            $this->assertSame('admin', $adminRoute['auth_required']);
        }
    }
}
