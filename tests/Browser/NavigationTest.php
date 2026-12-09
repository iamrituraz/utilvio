<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class NavigationTest extends DuskTestCase
{
    public function test_theme_toggle_persists_and_mobile_menu_opens(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->resize(1440, 900)
                ->visit('/')
                ->pause(300);

            $this->assertSame('light', $browser->script("return document.documentElement.getAttribute('data-bs-theme')")[0]);

            $browser->click('.d-none.d-xl-inline-flex[data-theme-toggle]')
                ->pause(250);
            $this->assertSame('dark', $browser->script("return document.documentElement.getAttribute('data-bs-theme')")[0]);

            $browser->refresh()->pause(300);
            $this->assertSame('dark', $browser->script("return document.documentElement.getAttribute('data-bs-theme')")[0]);

            $browser->click('.d-none.d-xl-inline-flex[data-theme-toggle]')
                ->pause(250);
            $this->assertSame('light', $browser->script("return document.documentElement.getAttribute('data-bs-theme')")[0]);

            // Mobile hamburger menu
            $browser->resize(375, 812)
                ->visit('/')
                ->click('.navbar-toggler')
                ->pause(400)
                ->assertVisible('#mainNavbar');
        });
    }
}
