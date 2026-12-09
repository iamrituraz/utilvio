<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Support\LayoutAssertionService;

class HomepageLayoutTest extends DuskTestCase
{
    public function test_homepage_desktop_and_mobile_layout_and_sections(): void
    {
        $layout = new LayoutAssertionService;

        $this->browse(function (Browser $browser) use ($layout) {
            $browser->resize(1440, 900)
                ->visit('/')
                ->assertTitleContains('Every Days Tool')
                ->assertSee('ALL-IN-ONE ONLINE TOOLS PLATFORM')
                ->assertSee('Every Tool You Need,')
                ->assertSee('Explore Tool Categories')
                ->assertSee('Popular Tools')
                ->assertSee('Explore All Tools')
                ->assertSee('Browse Categories')
                ->assertPresent('header.tn-navbar')
                ->assertPresent('footer.tn-footer')
                ->assertPresent('input[name="q"]');

            $layout->assertLayoutHealthy($browser, true);
            $consoleErrors = $layout->collectConsoleErrors($browser);
            $this->assertEmpty($consoleErrors, implode("\n", $consoleErrors));

            // Mobile layout check
            $browser->resize(375, 812)->visit('/');
            $layout->assertLayoutHealthy($browser, true);
        });
    }
}
