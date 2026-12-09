<?php

namespace Tests\Feature;

use App\Livewire\Frontend\ToolRunner;
use App\Models\ApiKey;
use App\Models\SavedCalculation;
use App\Models\Tool;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProviderPricingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingSeeder;
use Database\Seeders\ToolRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserDashboardTest extends TestCase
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

    public function test_all_dashboard_sections_render_for_authenticated_free_user(): void
    {
        $user = User::query()->where('email', 'user@toolforge.local')->firstOrFail();

        $routes = [
            'dashboard',
            'dashboard.favorites',
            'dashboard.saved',
            'dashboard.history',
            'dashboard.exports',
            'dashboard.usage',
            'dashboard.profile',
            'dashboard.api-keys',
            'dashboard.notifications',
            'dashboard.security',
            'dashboard.privacy',
        ];

        foreach ($routes as $routeName) {
            $this->actingAs($user)->get(route($routeName))->assertOk();
        }
    }

    public function test_user_can_favorite_save_reload_and_export_with_tracking(): void
    {
        $user = User::query()->where('email', 'user@toolforge.local')->firstOrFail();
        $tool = Tool::query()->where('slug', 'gst-calculator')->firstOrFail();

        $this->actingAs($user);

        Livewire::test(ToolRunner::class, ['tool' => $tool])
            ->call('toggleFavorite')
            ->assertSet('isFavorited', true)
            ->call('loadExample')
            ->call('execute')
            ->call('saveCalculation')
            ->assertSet('saveNotice', 'Saved to your free dashboard!')
            ->call('exportJson')
            ->assertFileDownloaded();

        $this->assertDatabaseHas('tool_favorites', ['user_id' => $user->id, 'tool_id' => $tool->id]);
        $this->assertDatabaseHas('saved_calculations', ['user_id' => $user->id, 'tool_id' => $tool->id]);
        $this->assertDatabaseHas('tool_export_logs', ['user_id' => $user->id, 'tool_id' => $tool->id, 'format' => 'json']);

        $calc = SavedCalculation::query()->where('user_id', $user->id)->firstOrFail();
        $this->get(route('tools.show', ['slug' => $tool->slug, 'saved' => $calc->id]))->assertOk();
    }

    public function test_user_cannot_delete_another_users_saved_calculation_or_api_key(): void
    {
        $owner = User::query()->where('email', 'user@toolforge.local')->firstOrFail();
        $other = User::factory()->create();
        $tool = Tool::query()->where('slug', 'gst-calculator')->firstOrFail();

        $calc = SavedCalculation::query()->create([
            'user_id' => $owner->id,
            'tool_id' => $tool->id,
            'title' => 'Private Calc',
            'input_data' => ['amount' => 100],
            'result_data' => ['tax_amount' => 18],
        ]);

        $key = ApiKey::query()->create([
            'user_id' => $owner->id,
            'name' => 'Owner Key',
            'key_hash' => hash('sha256', 'secret-token'),
            'key_prefix' => 'tf_live_owner',
            'status' => 'active',
        ]);

        $this->actingAs($other)
            ->delete(route('dashboard.saved.delete', $calc))
            ->assertForbidden();

        $this->actingAs($other)
            ->delete(route('dashboard.api-keys.revoke', $key))
            ->assertForbidden();

        $this->assertDatabaseHas('saved_calculations', ['id' => $calc->id]);
        $this->assertDatabaseHas('api_keys', ['id' => $key->id]);
    }

    public function test_api_key_lifecycle_preferences_password_purge_and_account_deletion(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPass123'),
        ]);

        // Create & revoke API key
        $this->actingAs($user)
            ->post(route('dashboard.api-keys.store'), [
                'name' => 'CLI Key',
                'scopes' => ['tools:read', 'tools:execute'],
            ])
            ->assertSessionHas('new_api_key');

        $apiKey = ApiKey::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertStringStartsWith('tf_live_', $apiKey->key_prefix);

        $this->actingAs($user)
            ->delete(route('dashboard.api-keys.revoke', $apiKey))
            ->assertRedirect();
        $this->assertDatabaseMissing('api_keys', ['id' => $apiKey->id]);

        // Update preferences & consent
        $this->actingAs($user)
            ->post(route('dashboard.privacy.preferences'), [
                'theme' => 'dark',
                'currency' => 'INR',
                'timezone' => 'Asia/Kolkata',
                'language' => 'en',
                'analytics_consent' => '1',
                'ad_consent' => '0',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('user_preferences', ['user_id' => $user->id, 'theme' => 'dark', 'currency' => 'INR']);
        $this->assertDatabaseHas('user_consent', ['user_id' => $user->id, 'analytics_consent' => 1, 'ad_consent' => 0]);

        // Change password
        $this->actingAs($user)
            ->post(route('dashboard.security.password'), [
                'current_password' => 'OldPass123',
                'password' => 'NewPass456',
                'password_confirmation' => 'NewPass456',
            ])
            ->assertRedirect();
        $this->assertTrue(Hash::check('NewPass456', $user->fresh()->password));

        // Purge saved data
        $tool = Tool::query()->firstOrFail();
        SavedCalculation::query()->create([
            'user_id' => $user->id,
            'tool_id' => $tool->id,
            'title' => 'Temp',
            'input_data' => [],
            'result_data' => [],
        ]);
        $this->actingAs($user)
            ->delete(route('dashboard.privacy.purge-data'))
            ->assertRedirect();
        $this->assertDatabaseMissing('saved_calculations', ['user_id' => $user->id]);

        // Delete account permanently
        $this->actingAs($user)
            ->delete(route('dashboard.privacy.delete-account'), ['password' => 'NewPass456'])
            ->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }
}
