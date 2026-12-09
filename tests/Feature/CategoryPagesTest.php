<?php

namespace Tests\Feature;

use App\Models\Category;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_active_category_pages_render_with_200(): void
    {
        $this->get('/categories')->assertStatus(200)->assertSee('Browse Tool Categories');

        $categories = Category::query()->active()->get();
        $this->assertNotEmpty($categories);

        foreach ($categories as $category) {
            $this->get('/categories/'.$category->slug)
                ->assertStatus(200)
                ->assertSee($category->name);
        }
    }
}
