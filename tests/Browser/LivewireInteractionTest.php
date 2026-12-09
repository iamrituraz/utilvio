<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class LivewireInteractionTest extends DuskTestCase
{
    public function test_all_tools_directory_livewire_search_and_filter_work(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->resize(1440, 900)
                ->visit('/tools')
                ->assertSee('All Free Online Tools')
                ->type('input[aria-label="Search tools"]', 'json')
                ->waitFor('button[wire\:click="resetFilters"]', 5)
                ->assertSee('JSON')
                ->click('button[wire\:click="resetFilters"]')
                ->waitUntilMissing('button[wire\:click="resetFilters"]', 5)
                ->assertSee('All Tools');
        });
    }
}
