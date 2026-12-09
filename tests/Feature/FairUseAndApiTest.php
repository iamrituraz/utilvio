<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\RateLimitLog;
use App\Models\SiteSetting;
use App\Models\Tool;
use App\Models\User;
use App\Services\UsageLimits\FairUseService;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProviderPricingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingSeeder;
use Database\Seeders\ToolRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FairUseAndApiTest extends TestCase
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

    public function test_daily_fair_use_enforces_quota_and_resets_cleanly(): void
    {
        SiteSetting::setValue('pdf_daily_guest', 2, 'fair_use');

        $tool = Tool::query()->where('slug', 'gst-calculator')->firstOrFail();
        $tool->update(['calculation_config' => ['fair_use_key' => 'pdf_daily']]);

        $fairUse = app(FairUseService::class);
        $identifier = 'session:guest-123';

        $this->assertTrue($fairUse->checkAllowance($tool, null, $identifier)['allowed']);
        $fairUse->consume($tool, $identifier, null, 'guest-123', '127.0.0.1');
        $fairUse->consume($tool, $identifier, null, 'guest-123', '127.0.0.1');

        $blocked = $fairUse->checkAllowance($tool, null, $identifier);
        $this->assertFalse($blocked['allowed']);
        $this->assertSame(0, $blocked['remaining']);
        $this->assertDatabaseHas('rate_limit_logs', ['tool_id' => $tool->id, 'attempts' => 2]);

        // Admin reset restores allowance
        $admin = User::query()->where('email', 'admin@toolforge.local')->firstOrFail();
        $log = RateLimitLog::query()->firstOrFail();

        $this->actingAs($admin)->get(route('admin.fair-use.index'))->assertOk();
        $this->actingAs($admin)->post(route('admin.fair-use.reset', $log))->assertRedirect();

        $this->assertTrue($fairUse->checkAllowance($tool, null, $identifier)['allowed']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'fair_use.reset']);
    }

    public function test_reset_fair_use_artisan_command_prunes_expired_windows(): void
    {
        RateLimitLog::query()->create([
            'limit_key' => 'pdf_daily:session:old',
            'attempts' => 5,
            'window_reset_at' => now()->subHour(),
            'created_at' => now()->subDay(),
        ]);

        $this->artisan('tools:reset-fair-use')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('rate_limit_logs', ['limit_key' => 'pdf_daily:session:old']);
    }

    public function test_rest_api_v1_public_endpoints_and_rate_limit_headers(): void
    {
        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertHeader('X-RateLimit-Limit');

        $this->getJson('/api/v1/tools')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->getJson('/api/v1/tools/gst-calculator')
            ->assertOk()
            ->assertJsonPath('data.access_level', 'free');

        $this->postJson('/api/v1/tools/gst-calculator/execute', [
            'amount' => 500,
            'tax_rate' => 18,
            'calculation_type' => 'exclusive',
            'currency' => 'INR',
            'supply_type' => 'intra_state',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tax_amount', 90);

        $this->getJson('/api/v1/usage')
            ->assertOk()
            ->assertJsonPath('authenticated', false);

        $this->assertDatabaseHas('api_usage_logs', ['endpoint' => '/api/v1/tools/gst-calculator/execute', 'status_code' => 200]);
    }

    public function test_rest_api_v1_personal_key_auth_and_rate_limit_429(): void
    {
        // Unauthenticated fails on user endpoints
        $this->getJson('/api/v1/user/history')->assertStatus(401);
        $this->getJson('/api/v1/user/favorites')->assertStatus(401);

        $user = User::query()->where('email', 'user@toolforge.local')->firstOrFail();
        $plainKey = 'tf_live_testkey1234567890abcdef1234';
        ApiKey::query()->create([
            'user_id' => $user->id,
            'name' => 'Test Key',
            'key_hash' => hash('sha256', $plainKey),
            'key_prefix' => substr($plainKey, 0, 14),
            'scopes' => ['tools:read', 'tools:execute', 'history:read'],
            'rate_limit_per_minute' => 2,
            'status' => 'active',
        ]);

        // 1st and 2nd calls pass
        $this->withHeader('Authorization', 'Bearer '.$plainKey)
            ->getJson('/api/v1/user/history')
            ->assertOk();

        $this->withHeader('X-API-Key', $plainKey)
            ->getJson('/api/v1/user/favorites')
            ->assertOk();

        // 3rd call hits fair-use 429 without paywall
        $this->withHeader('Authorization', 'Bearer '.$plainKey)
            ->getJson('/api/v1/user/history')
            ->assertStatus(429)
            ->assertJsonPath('error', 'fair_use_rate_limit');
    }
}
