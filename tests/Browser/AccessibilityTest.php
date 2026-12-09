<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Support\AccessibilityAuditService;

class AccessibilityTest extends DuskTestCase
{
    public function test_core_pages_have_no_critical_or_serious_axe_violations(): void
    {
        $axe = new AccessibilityAuditService;
        $urls = ['/', '/tools', '/tools/ai-api-cost-calculator', '/login'];

        $this->browse(function (Browser $browser) use ($axe, $urls) {
            foreach ($urls as $url) {
                $browser->resize(1440, 900)->visit($url)->pause(1100);
                $result = $axe->audit($browser);
                $critical = array_filter($result['violations'], fn (array $v) => $v['severity'] === 'P1');
                $this->assertEmpty(
                    $critical,
                    "Accessibility P1 violations on {$url}: ".json_encode($critical, JSON_PRETTY_PRINT)
                );
            }
        });
    }
}
