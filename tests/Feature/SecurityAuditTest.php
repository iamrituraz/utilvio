<?php

namespace Tests\Feature;

use App\Models\Tool;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\BlogPostSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProviderPricingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingSeeder;
use Database\Seeders\ToolRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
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
            BlogPostSeeder::class,
        ]);
    }

    public function test_sensitive_developer_inputs_are_never_stored_in_logs(): void
    {
        $secretToken = 'SUPER_SECRET_PROD_VALUE_DO_NOT_LOG';

        $this->postJson(route('tools.execute', 'env-linter'), [
            'env_content' => "DB_PASSWORD={$secretToken}\nAPP_ENV=production",
            'generate_example' => true,
        ])->assertOk();

        $this->postJson(route('tools.execute', 'password-entropy-estimator'), [
            'password' => $secretToken,
        ])->assertOk();

        $usageDump = json_encode(DB::table('tool_usage_logs')->get()->toArray());
        $auditDump = json_encode(DB::table('audit_logs')->get()->toArray());

        $this->assertStringNotContainsString($secretToken, (string) $usageDump);
        $this->assertStringNotContainsString($secretToken, (string) $auditDump);
    }

    public function test_sql_injection_payload_in_search_and_api_is_safe(): void
    {
        $payload = "' OR 1=1 --; DROP TABLE tools;";

        $this->get('/tools?q='.urlencode($payload))->assertOk();
        $this->getJson('/api/v1/tools?q='.urlencode($payload))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertGreaterThanOrEqual(100, Tool::query()->count());
    }

    public function test_avatar_upload_rejects_non_image_files(): void
    {
        $user = User::query()->where('email', 'user@toolforge.local')->firstOrFail();

        $fakePhp = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');

        $this->actingAs($user)
            ->post(route('dashboard.profile.update'), [
                'name' => 'Free User',
                'email' => $user->email,
                'avatar' => $fakePhp,
            ])
            ->assertSessionHasErrors('avatar');
    }

    public function test_all_admin_routes_enforce_rbac_and_system_pages_render_for_admin(): void
    {
        $member = User::query()->where('email', 'user@toolforge.local')->firstOrFail();
        $admin = User::query()->where('email', 'admin@toolforge.local')->firstOrFail();

        $adminRoutes = [
            'admin.dashboard',
            'admin.categories.index',
            'admin.tools.index',
            'admin.users.index',
            'admin.settings.index',
            'admin.fair-use.index',
            'admin.ads.index',
            'admin.affiliates.index',
            'admin.blog.index',
            'admin.seo.index',
            'admin.pricing.index',
            'admin.system.index',
            'admin.audit-logs.index',
        ];

        foreach ($adminRoutes as $routeName) {
            $this->actingAs($member)->get(route($routeName))->assertForbidden();
            $this->actingAs($admin)->get(route($routeName))->assertOk();
        }

        $this->actingAs($admin)->post(route('admin.system.clear-cache'))->assertRedirect();
    }

    public function test_no_paid_subscription_or_billing_tables_exist(): void
    {
        foreach (['subscriptions', 'payments', 'invoices', 'coupons', 'refunds', 'plans'] as $prohibited) {
            $this->assertFalse(Schema::hasTable($prohibited), "Prohibited billing table {$prohibited} exists.");
        }
    }

    public function test_html_email_previewer_strips_event_handlers_and_javascript_urls(): void
    {
        $res = $this->postJson(route('tools.execute', 'html-email-previewer'), [
            'email_html' => '<p>Hello</p><img src="x" onerror="alert(1)"><a href="javascript:alert(2)" onclick="alert(3)">Click</a>',
        ])->assertOk();

        $preview = $res->json('formatted.preview_html');
        $this->assertStringContainsString('<p>Hello</p>', $preview);
        $this->assertStringNotContainsString('onerror', $preview);
        $this->assertStringNotContainsString('onclick', $preview);
        $this->assertStringNotContainsString('javascript:', $preview);
    }

    public function test_api_key_scopes_are_enforced(): void
    {
        $user = User::query()->where('email', 'user@toolforge.local')->firstOrFail();
        $plainKey = 'tf_live_readonlykey1234567890abcdef';
        \App\Models\ApiKey::query()->create([
            'user_id' => $user->id,
            'name' => 'Read Only Key',
            'key_hash' => hash('sha256', $plainKey),
            'key_prefix' => substr($plainKey, 0, 14),
            'scopes' => ['tools:read'],
            'rate_limit_per_minute' => 60,
            'status' => 'active',
        ]);

        $this->withHeader('Authorization', 'Bearer '.$plainKey)
            ->getJson('/api/v1/tools')
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$plainKey)
            ->postJson('/api/v1/tools/base64-encoder-decoder/execute', [
                'action' => 'encode',
                'variant' => 'standard',
                'text' => 'Hello',
            ])
            ->assertStatus(403)
            ->assertJsonPath('error', 'insufficient_scope');

        $this->withHeader('Authorization', 'Bearer '.$plainKey)
            ->getJson('/api/v1/user/history')
            ->assertStatus(403)
            ->assertJsonPath('error', 'insufficient_scope');
    }

    public function test_non_admin_user_is_not_redirected_to_admin_after_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => 'user@toolforge.local',
            'password' => 'User@123456!',
        ])->assertRedirect(route('dashboard'));
    }
}
