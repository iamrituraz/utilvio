<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Support\LayoutAssertionService;
use Tests\Support\ViewportConfiguration;

class ResponsiveLayoutTest extends DuskTestCase
{
    public function test_core_pages_across_all_eight_viewports_without_horizontal_overflow(): void
    {
        $layout = new LayoutAssertionService;
        $viewports = ViewportConfiguration::all();
        $pages = [
            '/',
            '/tools',
            '/categories',
            '/tools/ai-api-cost-calculator',
            '/login',
        ];

        $this->browse(function (Browser $browser) use ($layout, $viewports, $pages) {
            foreach ($pages as $url) {
                foreach ($viewports as $vp) {
                    $browser->resize($vp['width'], $vp['height'])->visit($url);
                    $audit = $layout->assertLayoutHealthy($browser, true);
                    $this->assertFalse(
                        $audit['metrics']['horizontalOverflow'] ?? true,
                        "Horizontal overflow on {$url} at {$vp['label']} ({$vp['width']}x{$vp['height']})"
                    );
                }
            }
        });
    }
}
