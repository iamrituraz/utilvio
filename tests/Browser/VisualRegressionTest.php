<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Support\ScreenshotComparisonService;

class VisualRegressionTest extends DuskTestCase
{
    public function test_visual_regression_baseline_comparison_on_key_pages(): void
    {
        $screenshots = new ScreenshotComparisonService;
        $targets = [
            'home_desktop' => ['url' => '/', 'w' => 1440, 'h' => 900],
            'home_mobile' => ['url' => '/', 'w' => 375, 'h' => 812],
            'tools_desktop' => ['url' => '/tools', 'w' => 1440, 'h' => 900],
            'tool_detail_desktop' => ['url' => '/tools/ai-api-cost-calculator', 'w' => 1440, 'h' => 900],
        ];

        $this->browse(function (Browser $browser) use ($screenshots, $targets) {
            foreach ($targets as $name => $cfg) {
                $browser->resize($cfg['w'], $cfg['h'])
                    ->visit($cfg['url'])
                    ->pause(1000);

                $actualPath = $screenshots->actualPath($name);
                $browser->driver->takeScreenshot($actualPath);

                // Seed initial baseline only if none exists yet; never auto-approve existing baselines.
                if (! is_file($screenshots->baselinePath($name))) {
                    copy($actualPath, $screenshots->baselinePath($name));
                }

                $comparison = $screenshots->compare($name, 2.0, 15);
                $this->assertTrue(
                    $comparison['passed'],
                    "Visual regression detected for {$name}: {$comparison['diff_percentage']}% pixels changed (diff: {$comparison['diff']})"
                );
            }
        });
    }
}
