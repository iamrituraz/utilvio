<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_auth_pages_render_and_invalid_login_fails_validation(): void
    {
        $this->get('/login')->assertStatus(200)->assertSee('Welcome back');
        $this->get('/register')->assertStatus(200)->assertSee('Create your free account');
        $this->get('/forgot-password')->assertStatus(200);

        $this->post('/login', [
            'email' => 'user@toolforge.local',
            'password' => 'InvalidPassword!',
        ])->assertSessionHasErrors('email');
    }
}
