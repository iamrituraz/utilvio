<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Support\LayoutAssertionService;

class ToolWorkspaceTest extends DuskTestCase
{
    public function test_individual_tool_workspace_renders_and_executes_tools(): void
    {
        $layout = new LayoutAssertionService;
        // Using tools that execute reliably in browser context
        $tools = [
            '/tools/json-formatter',
            '/tools/ai-api-cost-calculator',
        ];

        $this->browse(function (Browser $browser) use ($layout, $tools) {
            foreach ($tools as $url) {
                $browser->resize(1440, 900)
                    ->visit($url)
                    ->assertPresent('nav[aria-label="breadcrumb"]')
                    ->assertSee('100% Free')
                    ->assertSee('About, Formula & Methodology')
                    ->assertSee('Related Tools')
                    ->script("document.querySelector('button[wire\\\\:click=\"loadExample\"]').scrollIntoView({block: 'center'})");
                $browser->pause(200)
                    ->click('button[wire\:click="loadExample"]')
                    ->pause(3000);
                $browser->script("document.querySelector('form[wire\\\\:submit=\"execute\"] button[type=\"submit\"]').scrollIntoView({block: 'center'})");
                $browser->pause(200)
                    ->press('Calculate / Run Tool')
                    ->waitFor('[data-tool-result]', 45)
                    ->assertPresent('[data-tool-result]');

                $layout->assertLayoutHealthy($browser, true);
                $consoleErrors = $layout->collectConsoleErrors($browser);
                $this->assertEmpty($consoleErrors, implode("\n", $consoleErrors));
            }
        });
    }
}
