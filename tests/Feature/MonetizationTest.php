<?php

namespace Tests\Feature;

use App\Livewire\Admin\AdManager;
use App\Livewire\Admin\AffiliateManager;
use App\Models\Advertisement;
use App\Models\Affiliate;
use App\Models\Tool;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProviderPricingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingSeeder;
use Database\Seeders\ToolRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MonetizationTest extends TestCase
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
            AdminUserSeeder::class,
        ]);
    }

    public function test_ads_render_on_standard_tools_and_hide_on_sensitive_dev_tools(): void
    {
        $admin = User::query()->where('email', 'admin@toolforge.local')->firstOrFail();
        $this->actingAs($admin);

        Livewire::test(AdManager::class)
            ->set('title', 'Below Tool Banner')
            ->set('placement', 'below_tool')
            ->set('ad_code', '<div class="test-ad-banner">Sponsor Banner Content</div>')
            ->set('device_target', 'all')
            ->set('status', 'active')
            ->call('save')
            ->assertHasNoErrors();

        $ad = Advertisement::query()->where('title', 'Below Tool Banner')->firstOrFail();

        // Standard calculator displays ad and increments impressions
        $this->get(route('tools.show', 'gst-calculator'))
            ->assertOk()
            ->assertSee('Sponsor Banner Content');

        $this->assertSame(1, $ad->fresh()->impressions);

        // Sensitive developer utility MUST NOT display ads
        $this->get(route('tools.show', 'json-formatter'))
            ->assertOk()
            ->assertDontSee('Sponsor Banner Content');

        $this->get(route('tools.show', 'env-linter'))
            ->assertOk()
            ->assertDontSee('Sponsor Banner Content');

        // Track ad click
        $this->postJson(route('ads.click', $ad), ['tool_id' => 1])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('ad_clicks', ['advertisement_id' => $ad->id]);
    }

    public function test_affiliate_and_sponsored_placement_lifecycle_and_click_redirect(): void
    {
        $admin = User::query()->where('email', 'admin@toolforge.local')->firstOrFail();
        $tool = Tool::query()->where('slug', 'ai-api-cost-calculator')->firstOrFail();

        $this->actingAs($admin);

        Livewire::test(AffiliateManager::class)
            ->set('company_name', 'CloudScale Partner')
            ->set('website', 'https://partner.example.com')
            ->set('affiliate_url', 'https://partner.example.com/?ref=toolforge')
            ->set('commission_type', 'percentage')
            ->set('commission_value', '20.00')
            ->set('verified_revenue', '450.00')
            ->set('verified_conversions', 9)
            ->set('status', 'active')
            ->call('save')
            ->assertHasNoErrors();

        $affiliate = Affiliate::query()->where('company_name', 'CloudScale Partner')->firstOrFail();

        Livewire::test(AffiliateManager::class)
            ->set('assign_tool_id', $tool->id)
            ->set('assign_affiliate_id', $affiliate->id)
            ->set('assign_placement', 'below_result')
            ->set('assign_label', 'Deploy AI APIs Faster')
            ->set('assign_is_sponsored', true)
            ->set('assign_is_approved', true)
            ->call('assignToTool')
            ->assertHasNoErrors();

        // Visible with explicit Sponsored badge & disclosure
        $this->get(route('tools.show', $tool->slug))
            ->assertOk()
            ->assertSee('Deploy AI APIs Faster')
            ->assertSee('Sponsored')
            ->assertSee('Partner Disclosure');

        // Click tracking redirect
        $this->get(route('affiliates.go', ['affiliate' => $affiliate->id, 'tool' => $tool->id]))
            ->assertRedirect('https://partner.example.com/?ref=toolforge');

        $this->assertDatabaseHas('affiliate_clicks', [
            'affiliate_id' => $affiliate->id,
            'tool_id' => $tool->id,
        ]);

        // Admin pages & overview revenue render
        $this->get(route('admin.ads.index'))->assertOk();
        $this->get(route('admin.affiliates.index'))->assertOk();
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('$450.00');
    }

    public function test_non_admin_cannot_access_monetization_admin_pages(): void
    {
        $user = User::query()->where('email', 'user@toolforge.local')->firstOrFail();

        $this->actingAs($user)->get(route('admin.ads.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.affiliates.index'))->assertForbidden();
    }
}
