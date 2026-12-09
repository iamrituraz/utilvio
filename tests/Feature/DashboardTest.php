<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_authenticated_user_and_admin_dashboards_render(): void
    {
        $member = User::query()->where('email', 'user@toolforge.local')->firstOrFail();
        $admin = User::query()->where('email', 'admin@toolforge.local')->firstOrFail();

        $this->actingAs($member)->get('/dashboard')->assertStatus(200)->assertSee('Free User Workspace');
        $this->actingAs($member)->get('/admin')->assertStatus(403);
        $this->actingAs($admin)->get('/admin')->assertStatus(200)->assertSee('Admin Overview');
    }
}
