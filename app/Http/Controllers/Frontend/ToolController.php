<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Tool;
use App\Services\Analytics\AnalyticsService;
use App\Services\SEO\SeoService;
use App\Services\ToolRegistry\ToolRegistry;
use App\Services\UsageLimits\FairUseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ToolController extends Controller
{
    public function index(Request $request, SeoService $seo): View
    {
        $title = 'All Free Online Tools & Calculators | '.\App\Support\Brand::name();
        $description = 'Browse 100+ free online tools, calculators, AI utilities, PDF & image tools, developer utilities, and productivity solutions on Every Days Tool.';
        $seoMeta = $seo->buildMeta([
            'title' => $title,
            'description' => $description,
            'append_suffix' => false,
            'schemas' => [
                $seo->webPageSchema($title, $description, \App\Support\Brand::canonicalUrl(route('tools.index'))),
                $seo->breadcrumbSchema([
                    ['name' => 'Home', 'url' => route('home')],
                    ['name' => 'All Tools', 'url' => route('tools.index')],
                ]),
            ],
        ]);

        return view('frontend.tools.index', [
            'seoMeta' => $seoMeta,
            'pageHeading' => 'All Free Online Tools',
            'pageLead' => 'Every tool is free forever with zero mandatory login or paywalls.',
            'initialCategory' => (string) $request->query('category', ''),
        ]);
    }

    public function hub(Request $request, SeoService $seo): View
    {
        $categorySlug = (string) $request->route('categorySlug', 'business-tools');
        $heading = (string) $request->route('heading', 'Free Online Tools');
        $lead = (string) $request->route('lead', '100% free online tools and calculators.');

        $category = Category::query()->where('slug', $categorySlug)->first();
        $title = $category ? $seo->buildCategoryTitle($category) : ($heading.' | '.\App\Support\Brand::name());
        $description = $category ? $seo->buildCategoryDescription($category) : $lead;

        $seoMeta = $seo->buildMeta([
            'title' => $title,
            'description' => $description,
            'append_suffix' => false,
            'schemas' => [
                $seo->webPageSchema($title, $description, \App\Support\Brand::canonicalUrl(url()->current())),
                $seo->breadcrumbSchema([
                    ['name' => 'Home', 'url' => route('home')],
                    ['name' => $heading, 'url' => url()->current()],
                ]),
            ],
        ]);

        return view('frontend.tools.index', [
            'seoMeta' => $seoMeta,
            'pageHeading' => $heading,
            'pageLead' => $lead,
            'initialCategory' => $categorySlug,
        ]);
    }

    public function show(string $slug, ToolRegistry $registry, SeoService $seo, AnalyticsService $analytics, FairUseService $fairUse, Request $request): View
    {
        $tool = Tool::query()
            ->with('category')
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $analytics->recordToolView($tool);

        $implementation = $registry->has($tool->slug) ? $registry->resolve($tool->slug) : null;
        $relatedTools = Tool::query()
            ->with('category')
            ->published()
            ->where('category_id', $tool->category_id)
            ->where('id', '!=', $tool->id)
            ->ordered()
            ->limit(6)
            ->get();

        $relatedGuides = BlogPost::query()
            ->published()
            ->when($tool->category_id, fn ($q) => $q->where('category_id', $tool->category_id))
            ->latest('published_at')
            ->limit(3)
            ->get();

        $identifier = auth()->id() ? 'user:'.auth()->id() : 'session:'.$request->session()->getId();
        $allowance = $fairUse->checkAllowance($tool, auth()->user(), $identifier);

        $schemas = [
            $seo->softwareApplicationSchema($tool),
            $seo->breadcrumbSchema([
                ['name' => 'Home', 'url' => route('home')],
                ['name' => $tool->category?->name ?? 'Tools', 'url' => $tool->category ? route('categories.show', $tool->category->slug) : route('tools.index')],
                ['name' => $tool->name, 'url' => route('tools.show', $tool->slug)],
            ]),
        ];

        $faqs = $implementation?->getMetadata()['faqs'] ?? [];
        if ($faqSchema = $seo->faqSchema($faqs)) {
            $schemas[] = $faqSchema;
        }

        $seoMeta = $seo->buildMeta([
            'title' => $seo->buildToolTitle($tool),
            'description' => $seo->buildToolDescription($tool),
            'keywords' => $tool->meta_keywords ?: ($tool->name.', '.($tool->category?->name ?? 'online utility').', free online tool, Every Days Tool'),
            'canonical' => $tool->canonical_url ?: route('tools.show', $tool->slug),
            'append_suffix' => false,
            'schemas' => $schemas,
        ]);

        return view('frontend.tools.show', compact('tool', 'implementation', 'relatedTools', 'relatedGuides', 'allowance', 'seoMeta'));
    }

    public function execute(string $slug, Request $request, ToolRegistry $registry, FairUseService $fairUse, AnalyticsService $analytics): JsonResponse
    {
        $tool = Tool::query()->published()->where('slug', $slug)->firstOrFail();

        if (! $registry->has($tool->slug)) {
            return response()->json([
                'success' => false,
                'message' => 'This tool processor is not yet enabled in the registry.',
            ], 501);
        }

        $identifier = auth()->id() ? 'user:'.auth()->id() : 'session:'.$request->session()->getId();
        $allowance = $fairUse->checkAllowance($tool, auth()->user(), $identifier);

        if (! $allowance['allowed']) {
            return response()->json([
                'success' => false,
                'message' => 'Daily fair-use limit reached for this resource-intensive tool. All tools remain free — quota resets daily.',
                'allowance' => $allowance,
            ], 429);
        }

        $implementation = $registry->resolve($tool->slug);
        $result = $implementation->safeRun($request->except(['_token']));

        $fairUse->consume($tool, $identifier, auth()->user(), $request->session()->getId(), $request->ip());
        $analytics->recordToolExecution(
            $tool,
            auth()->id(),
            $request->session()->getId(),
            $result['execution_time_ms'] ?? 0,
            ($result['success'] ?? false) ? 'success' : 'failed'
        );

        return response()->json($result, ($result['success'] ?? false) ? 200 : 422);
    }
}
