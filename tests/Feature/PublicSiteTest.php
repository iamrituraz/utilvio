<?php

namespace Tests\Feature;

use Database\Seeders\CategorySeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolePermissionSeeder::class,
            CategorySeeder::class,
            SiteSettingSeeder::class,
        ]);
    }

    public function test_homepage_renders_with_required_headline_and_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Every Days Tool')
            ->assertSee('Every Tool You Need,')
            ->assertSee('Every Day.')
            ->assertSee('Explore All Tools')
            ->assertSee('Browse Categories')
            ->assertDontSee('Pricing Plans')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_public_directory_categories_and_trust_pages_render(): void
    {
        $this->get('/tools')->assertOk()->assertSee('All Free Online Tools');
        $this->get('/categories')->assertOk()->assertSee('AI & LLM Tools');
        $this->get('/categories/ai-tools')->assertOk()->assertSee('AI & LLM Tools');
        $this->get('/calculators')->assertOk();
        $this->get('/ai-tools')->assertOk();
        $this->get('/developer-tools')->assertOk();
        $this->get('/business-tools')->assertOk();
        $this->get('/creator-tools')->assertOk();
        $this->get('/seo-tools')->assertOk();
        $this->get('/india-calculators')->assertOk();
        $this->get('/blog')->assertOk();
        $this->get('/about')->assertOk();
        $this->get('/privacy-policy')->assertOk();
        $this->get('/terms')->assertOk();
        $this->get('/disclaimer')->assertOk();
        $this->get('/cookie-policy')->assertOk();
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8');
    }

    public function test_contact_form_stores_message(): void
    {
        $response = $this->post('/contact', [
            'name' => 'Jane Developer',
            'email' => 'jane@example.com',
            'subject' => 'Calculator Question',
            'message' => 'Hello, I love the free-first platform design!',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('contact_messages', [
            'email' => 'jane@example.com',
            'subject' => 'Calculator Question',
            'status' => 'new',
        ]);
    }
}
