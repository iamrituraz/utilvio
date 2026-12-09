<?php

namespace Tests\Feature;

use App\Livewire\Frontend\ToolRunner;
use App\Models\Tool;
use App\Services\ToolRegistry\ToolRegistry;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProviderPricingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingSeeder;
use Database\Seeders\ToolRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Phase2ToolsIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolePermissionSeeder::class,
            CategorySeeder::class,
            SiteSettingSeeder::class,
            ProviderPricingSeeder::class,
            ToolRegistrySeeder::class,
        ]);
    }

    public function test_all_registered_tools_render_for_guests(): void
    {
        $registry = app(ToolRegistry::class);
        $slugs = array_keys($registry->registeredClasses());

        $this->assertGreaterThanOrEqual(100, count($slugs));

        foreach ($slugs as $slug) {
            $this->get(route('tools.show', $slug))->assertOk();
        }
    }

    public function test_guest_can_execute_tool_via_post_endpoint(): void
    {
        $response = $this->postJson(route('tools.execute', 'gst-calculator'), [
            'amount' => 1000,
            'tax_rate' => 18,
            'calculation_type' => 'exclusive',
            'currency' => 'INR',
            'supply_type' => 'intra_state',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tax_amount', 180);
    }

    public function test_livewire_tool_runner_executes_and_exports_json_csv_and_pdf(): void
    {
        $tool = Tool::query()->where('slug', 'loan-emi-calculator')->firstOrFail();

        $component = Livewire::test(ToolRunner::class, ['tool' => $tool])
            ->call('loadExample')
            ->call('execute')
            ->assertSet('errorMessage', null);

        $jsonDownload = $component->call('exportJson');
        $jsonDownload->assertFileDownloaded();

        $csvDownload = $component->call('exportCsv');
        $csvDownload->assertFileDownloaded();

        $pdfDownload = $component->call('exportPdf');
        $pdfDownload->assertFileDownloaded();
    }
}
