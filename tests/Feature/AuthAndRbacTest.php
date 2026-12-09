<?php

namespace Tests\Feature;

use App\Livewire\Admin\CategoryManager;
use App\Livewire\Admin\ToolManager;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolePermissionSeeder::class,
            CategorySeeder::class,
            SiteSettingSeeder::class,
            AdminUserSeeder::class,
        ]);
    }

    public function test_guest_can_register_free_user_account(): void
    {
        $response = $this->post('/register', [
            'name' => 'Free Member',
            'email' => 'member@example.com',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'member@example.com', 'status' => 'active']);
        $this->assertDatabaseHas('user_preferences', ['currency' => 'USD']);
    }

    public function test_regular_user_cannot_access_admin_dashboard(): void
    {
        $user = User::query()->where('email', 'user@toolforge.local')->firstOrFail();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Free User Workspace');

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_admin_can_access_dashboard_and_manage_users_and_settings(): void
    {
        $admin = User::query()->where('email', 'admin@toolforge.local')->firstOrFail();
        $member = User::query()->where('email', 'user@toolforge.local')->firstOrFail();

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Admin Overview');
        $this->actingAs($admin)->get('/admin/categories')->assertOk();
        $this->actingAs($admin)->get('/admin/tools')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
        $this->actingAs($admin)->get('/admin/audit-logs')->assertOk();

        // Suspend regular user
        $this->actingAs($admin)
            ->post(route('admin.users.toggle-status', $member))
            ->assertRedirect();

        $this->assertSame('suspended', $member->fresh()->status);

        // Log out admin first, then verify suspended user cannot log in
        $this->post('/logout');

        $this->post('/login', [
            'email' => 'user@toolforge.local',
            'password' => 'User@123456!',
        ])->assertSessionHasErrors('email');

        // Verify admin settings update works and logs audit entry
        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'site_name' => 'ToolForge',
                'site_tagline' => '100+ Free Online Tools',
                'contact_email' => 'support@toolforge.local',
                'fair_use_enabled' => '1',
                'pdf_daily_guest' => 5,
                'pdf_daily_user' => 15,
                'mock_rows_guest' => 500,
                'mock_rows_user' => 2000,
                'url_scan_guest' => 3,
                'url_scan_user' => 10,
                'affiliate_disclosure' => 'All tools remain free.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.updated']);
    }

    public function test_admin_livewire_category_and_tool_management_works(): void
    {
        $admin = User::query()->where('email', 'admin@toolforge.local')->firstOrFail();
        $this->actingAs($admin);

        Livewire::test(CategoryManager::class)
            ->set('name', 'Test Engineering')
            ->set('slug', 'test-engineering')
            ->set('icon', 'cpu')
            ->set('sort_order', 20)
            ->set('status', 'active')
            ->call('save')
            ->assertHasNoErrors();

        $category = Category::query()->where('slug', 'test-engineering')->firstOrFail();

        Livewire::test(ToolManager::class)
            ->set('category_id', $category->id)
            ->set('name', 'Sample Admin Tool')
            ->set('slug', 'sample-admin-tool')
            ->set('short_description', 'Created via Livewire ToolManager')
            ->set('input_schema_json', '[{"name":"val","type":"number"}]')
            ->set('output_schema_json', '[]')
            ->set('calculation_config_json', '{"fair_use_key":"pdf_daily"}')
            ->set('status', 'active')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tools', [
            'slug' => 'sample-admin-tool',
            'category_id' => $category->id,
            'access_level' => 'free',
        ]);
    }
}
