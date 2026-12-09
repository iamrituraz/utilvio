<?php

namespace Tests\Support;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Tool;
use App\Services\ToolRegistry\ToolRegistry;
use Illuminate\Support\Facades\Route;
use Throwable;

class PageDiscoveryService
{
    /**
     * Discover all routes and dynamic content pages from Laravel routes,
     * ToolRegistry, Category catalog, and Blog posts.
     *
     * @return array<int, array<string, mixed>>
     */
    public function discoverAll(bool $includeDynamicContent = true): array
    {
        $discovered = [];

        foreach (Route::getRoutes() as $route) {
            $uri = '/'.ltrim($route->uri(), '/');
            $methods = array_values(array_diff($route->methods(), ['HEAD']));
            $name = $route->getName() ?? '';
            $middleware = $route->gatherMiddleware();

            $category = $this->classifyRoute($uri, $name);
            $authReq = $this->detectAuthRequirement($middleware, $uri);
            $authz = $this->detectAuthorization($middleware, $uri);

            $isGet = in_array('GET', $route->methods(), true);
            $hasParams = str_contains($uri, '{');
            $isInternal = str_starts_with($uri, '/livewire')
                || str_starts_with($uri, '/up')
                || str_starts_with($uri, '/sanctum')
                || str_starts_with($uri, '/dusk');

            $eligible = $isGet && ! $hasParams && ! $isInternal && $category !== 'api' && ! $this->isNonVisualAction($uri, $name);

            $skipReason = null;
            if (! $isGet) {
                $skipReason = 'Non-GET mutation endpoint';
            } elseif ($category === 'api') {
                $skipReason = 'JSON API endpoint (excluded from browser layout tests)';
            } elseif ($isInternal) {
                $skipReason = 'Framework internal endpoint';
            } elseif ($hasParams) {
                $skipReason = 'Parameterized route (expanded via model discovery)';
            } elseif ($this->isNonVisualAction($uri, $name)) {
                $skipReason = 'Non-HTML redirect/verification/XML endpoint';
            }

            $discovered[] = [
                'url' => $uri,
                'route_name' => $name,
                'methods' => $methods,
                'category' => $category,
                'auth_required' => $authReq,
                'authorization' => $authz,
                'expected_title' => $this->expectedTitleFor($uri, $category),
                'eligible_for_browser' => $eligible,
                'skip_reason' => $skipReason,
                'test_status' => 'pending',
            ];
        }

        if ($includeDynamicContent) {
            $discovered = array_merge($discovered, $this->discoverDynamicPages());
        }

        return $discovered;
    }

    /**
     * Return only routes eligible for Dusk browser layout & responsive testing.
     *
     * @return array<int, array<string, mixed>>
     */
    public function eligibleBrowserPages(string $authScope = 'public'): array
    {
        return array_values(array_filter(
            $this->discoverAll(true),
            fn (array $item) => $item['eligible_for_browser'] && $item['auth_required'] === $authScope
        ));
    }

    /**
     * Expand parameterized routes using ToolRegistry, Category, and BlogPost records.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function discoverDynamicPages(): array
    {
        $items = [];

        try {
            $categories = Category::query()->active()->orderBy('sort_order')->get();
            foreach ($categories as $category) {
                $items[] = [
                    'url' => '/categories/'.$category->slug,
                    'route_name' => 'categories.show',
                    'methods' => ['GET'],
                    'category' => 'category',
                    'auth_required' => 'none',
                    'authorization' => 'public',
                    'expected_title' => $category->name,
                    'eligible_for_browser' => true,
                    'skip_reason' => null,
                    'test_status' => 'pending',
                ];
            }

            $registry = app(ToolRegistry::class);
            $tools = Tool::query()->published()->orderBy('id')->get();
            foreach ($tools as $tool) {
                $hasImpl = $registry->has($tool->slug);
                $items[] = [
                    'url' => '/tools/'.$tool->slug,
                    'route_name' => 'tools.show',
                    'methods' => ['GET'],
                    'category' => 'tool',
                    'slug' => $tool->slug,
                    'has_implementation' => $hasImpl,
                    'auth_required' => 'none',
                    'authorization' => 'public',
                    'expected_title' => $tool->name,
                    'eligible_for_browser' => true,
                    'skip_reason' => null,
                    'test_status' => 'pending',
                ];
            }

            $posts = BlogPost::query()->published()->orderByDesc('published_at')->get();
            foreach ($posts as $post) {
                $items[] = [
                    'url' => '/blog/'.$post->slug,
                    'route_name' => 'blog.show',
                    'methods' => ['GET'],
                    'category' => 'blog',
                    'auth_required' => 'none',
                    'authorization' => 'public',
                    'expected_title' => $post->title,
                    'eligible_for_browser' => true,
                    'skip_reason' => null,
                    'test_status' => 'pending',
                ];
            }
        } catch (Throwable) {
            // Database may not be migrated in isolated unit-test context.
        }

        return $items;
    }

    protected function classifyRoute(string $uri, string $name): string
    {
        if (str_starts_with($uri, '/api')) {
            return 'api';
        }
        if (str_starts_with($uri, '/admin')) {
            return 'admin';
        }
        if (str_starts_with($uri, '/dashboard')) {
            return 'dashboard';
        }
        if (in_array($uri, ['/login', '/register', '/forgot-password', '/reset-password/{token}', '/email/verify'], true) || str_contains($name, 'password') || str_contains($name, 'verification')) {
            return 'auth';
        }
        if ($uri === '/') {
            return 'homepage';
        }
        if (str_starts_with($uri, '/tools')) {
            return 'tool_directory';
        }
        if (str_starts_with($uri, '/categories')) {
            return 'category';
        }
        if (str_starts_with($uri, '/blog')) {
            return 'blog';
        }

        return 'public';
    }

    protected function detectAuthRequirement(array $middleware, string $uri): string
    {
        $flat = implode(',', $middleware);
        if (str_contains($flat, 'role:admin') || str_starts_with($uri, '/admin')) {
            return 'admin';
        }
        if (str_contains($flat, 'auth') || str_starts_with($uri, '/dashboard')) {
            return 'user';
        }

        return 'none';
    }

    protected function detectAuthorization(array $middleware, string $uri): string
    {
        $flat = implode(',', $middleware);
        if (str_contains($flat, 'role:admin') || str_starts_with($uri, '/admin')) {
            return 'admin_only';
        }
        if (str_contains($flat, 'auth') || str_starts_with($uri, '/dashboard')) {
            return 'authenticated_user';
        }

        return 'public';
    }

    protected function isNonVisualAction(string $uri, string $name): bool
    {
        return in_array($uri, ['/sitemap.xml', '/email/verify'], true)
            || str_starts_with($uri, '/go/')
            || str_starts_with($uri, '/ads/');
    }

    protected function expectedTitleFor(string $uri, string $category): string
    {
        return match ($uri) {
            '/' => 'Every Days Tool',
            '/tools' => 'All Free Online Tools',
            '/categories' => 'Browse Tool Categories',
            '/blog' => 'Guides',
            '/login', '/register', '/forgot-password' => 'Every Days Tool',
            default => ucfirst($category).' — Every Days Tool',
        };
    }
}
