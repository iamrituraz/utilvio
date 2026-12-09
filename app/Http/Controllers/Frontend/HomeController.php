<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Tool;
use App\Services\SEO\SeoService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(SeoService $seo): View
    {
        $categories = Category::query()
            ->active()
            ->roots()
            ->withCount(['tools as active_tools_count' => fn ($q) => $q->published()])
            ->ordered()
            ->get();

        $publishedBase = fn () => Tool::query()->with('category')->published();

        $popularTools = $publishedBase()->popular()->ordered()->limit(8)->get();
        $trendingTools = $publishedBase()->trending()->ordered()->limit(8)->get();
        $newTools = $publishedBase()->where('is_new', true)->ordered()->limit(8)->get();
        $featuredCalculators = $publishedBase()->featured()->where('tool_type', 'calculator')->ordered()->limit(4)->get();
        $developerTools = $publishedBase()->whereHas('category', fn ($q) => $q->where('slug', 'developer-tools'))->ordered()->limit(4)->get();
        $aiTools = $publishedBase()->whereHas('category', fn ($q) => $q->where('slug', 'ai-tools'))->ordered()->limit(4)->get();
        $businessTools = $publishedBase()->whereHas('category', fn ($q) => $q->where('slug', 'business-tools'))->ordered()->limit(4)->get();
        $creatorTools = $publishedBase()->whereHas('category', fn ($q) => $q->where('slug', 'creator-tools'))->ordered()->limit(4)->get();

        $latestPosts = BlogPost::query()
            ->published()
            ->with('category')
            ->latest('published_at')
            ->limit(3)
            ->get();

        $totalPublishedTools = Tool::query()->published()->count();

        $seoMeta = $seo->buildMeta([
            'title' => (string) config('brand.seo.homepage_title', 'Every Days Tool – Free Online Tools, Calculators & AI Utilities'),
            'description' => (string) config('brand.seo.homepage_description'),
            'append_suffix' => false,
        ]);

        return view('frontend.home', compact(
            'categories',
            'popularTools',
            'trendingTools',
            'newTools',
            'featuredCalculators',
            'developerTools',
            'aiTools',
            'businessTools',
            'creatorTools',
            'latestPosts',
            'totalPublishedTools',
            'seoMeta'
        ));
    }
}
