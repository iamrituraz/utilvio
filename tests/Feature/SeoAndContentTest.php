<?php

namespace Tests\Feature;

use App\Livewire\Admin\BlogManager;
use App\Livewire\Admin\SeoManager;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\SeoRedirect;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\BlogPostSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProviderPricingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingSeeder;
use Database\Seeders\ToolRegistrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SeoAndContentTest extends TestCase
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

    public function test_tool_page_emits_software_application_breadcrumb_and_faq_schemas_without_fake_ratings(): void
    {
        $response = $this->get(route('tools.show', 'ai-api-cost-calculator'));

        $response->assertOk()
            ->assertSee('"@type":"SoftwareApplication"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertDontSee('aggregateRating', false);
    }

    public function test_blog_article_renders_markdown_safely_with_article_schema_and_related_tools(): void
    {
        $post = BlogPost::query()->firstOrFail();

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSee($post->title);

        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee($post->title)
            ->assertSee('"@type":"Article"', false)
            ->assertSee('Related Free Tools');
    }

    public function test_seo_redirect_middleware_redirects_active_rules(): void
    {
        SeoRedirect::query()->create([
            'source_path' => '/legacy-gst-tool',
            'destination_path' => '/tools/gst-calculator',
            'redirect_type' => 301,
            'status' => 'active',
        ]);

        $this->get('/legacy-gst-tool')
            ->assertStatus(301)
            ->assertRedirect('/tools/gst-calculator');
    }

    public function test_sitemap_includes_hubs_tools_categories_and_blog_posts(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('https://everydaystool.com/tools/gst-calculator')
            ->assertSee('/ai-tools')
            ->assertSee('/disclaimer')
            ->assertSee('/cookie-policy')
            ->assertSee('/blog/estimate-llm-api-and-agent-costs');
    }

    public function test_every_days_tool_seo_metadata_canonical_redirects_and_trust_pages(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Every Days Tool – Free Online Tools, Calculators &amp; AI Utilities', false)
            ->assertSee('https://everydaystool.com/', false)
            ->assertSee('property="og:site_name" content="Every Days Tool"', false)
            ->assertSee('every-days-tool-og.png', false)
            ->assertSee('site.webmanifest', false)
            ->assertDontSee('ToolNest')
            ->assertDontSee('ToolForge');

        $this->get(route('tools.show', 'gst-calculator'))
            ->assertOk()
            ->assertSee('https://everydaystool.com/tools/gst-calculator', false)
            ->assertSee('Every Days Tool');

        $this->get(route('pages.disclaimer'))->assertOk()->assertSee('Disclaimer')->assertSee('Every Days Tool');
        $this->get(route('pages.cookies'))->assertOk()->assertSee('Cookie Policy')->assertSee('Every Days Tool');

        $redirectResponse = $this->app->handle(\Illuminate\Http\Request::create('/tools/', 'GET'));
        $this->assertSame(301, $redirectResponse->getStatusCode());
        $this->assertSame('/tools', parse_url((string) $redirectResponse->headers->get('Location'), PHP_URL_PATH));
    }

    public function test_admin_blog_and_seo_managers_work_end_to_end(): void
    {
        $admin = User::query()->where('email', 'admin@toolforge.local')->firstOrFail();
        $category = Category::query()->firstOrFail();

        $this->actingAs($admin);
        $this->get(route('admin.blog.index'))->assertOk();
        $this->get(route('admin.seo.index'))->assertOk();

        Livewire::test(BlogManager::class)
            ->set('category_id', $category->id)
            ->set('title', 'FinOps Cloud Egress Guide')
            ->set('slug', 'finops-cloud-egress-guide')
            ->set('content', "## Cloud Egress\n\nUse **zero-egress** storage when serving heavy assets.")
            ->set('status', 'published')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('blog_posts', ['slug' => 'finops-cloud-egress-guide', 'status' => 'published']);

        $originalRobots = is_file(public_path('robots.txt')) ? file_get_contents(public_path('robots.txt')) : '';

        Livewire::test(SeoManager::class)
            ->set('google_site_verification', 'gsc_verify_token_123')
            ->call('saveGlobalSeo')
            ->assertHasNoErrors()
            ->set('source_path', 'old-emi')
            ->set('destination_path', '/tools/loan-emi-calculator')
            ->set('redirect_type', 302)
            ->call('createRedirect')
            ->assertHasNoErrors();

        if ($originalRobots !== '') {
            file_put_contents(public_path('robots.txt'), $originalRobots);
        }

        $this->get('/')->assertOk()->assertSee('gsc_verify_token_123', false);
        $this->get('/old-emi')->assertStatus(302)->assertRedirect('/tools/loan-emi-calculator');
    }
}
