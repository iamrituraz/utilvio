<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Tool;
use App\Services\SEO\SeoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use League\CommonMark\CommonMarkConverter;

class PageController extends Controller
{
    public function categoriesIndex(SeoService $seo): View
    {
        $categories = Category::query()
            ->active()
            ->roots()
            ->withCount(['tools as active_tools_count' => fn ($q) => $q->published()])
            ->ordered()
            ->get();

        return view('frontend.categories.index', [
            'categories' => $categories,
            'seoMeta' => $seo->buildMeta([
                'title' => 'Browse Tool Categories',
                'description' => 'Explore all calculator, AI, developer, SEO, cloud FinOps, creator, and utility tool categories.',
            ]),
        ]);
    }

    public function categoriesShow(string $slug, SeoService $seo): View
    {
        $category = Category::query()
            ->active()
            ->where('slug', $slug)
            ->with(['children' => fn ($q) => $q->active()->ordered()])
            ->firstOrFail();

        $tools = Tool::query()
            ->with('category')
            ->published()
            ->where('category_id', $category->id)
            ->ordered()
            ->paginate(24);

        $title = $seo->buildCategoryTitle($category);
        $description = $seo->buildCategoryDescription($category);

        return view('frontend.categories.show', [
            'category' => $category,
            'tools' => $tools,
            'seoMeta' => $seo->buildMeta([
                'title' => $title,
                'description' => $description,
                'append_suffix' => false,
                'schemas' => [
                    $seo->webPageSchema($title, $description, \App\Support\Brand::canonicalUrl(route('categories.show', $category->slug))),
                    $seo->breadcrumbSchema([
                        ['name' => 'Home', 'url' => route('home')],
                        ['name' => 'Categories', 'url' => route('categories.index')],
                        ['name' => $category->name, 'url' => route('categories.show', $category->slug)],
                    ]),
                ],
            ]),
        ]);
    }

    public function blogIndex(SeoService $seo): View
    {
        $posts = BlogPost::query()
            ->published()
            ->with(['category', 'author'])
            ->latest('published_at')
            ->paginate(12);

        return view('frontend.blog.index', [
            'posts' => $posts,
            'seoMeta' => $seo->buildMeta([
                'title' => 'Guides, Tutorials & Methodology',
                'description' => 'Practical engineering, FinOps, AI pricing, and calculator guides.',
            ]),
        ]);
    }

    public function blogShow(string $slug, SeoService $seo): View
    {
        $post = BlogPost::query()->published()->with(['category', 'author'])->where('slug', $slug)->firstOrFail();

        $converter = new CommonMarkConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
        $renderedHtml = $converter->convert($post->content)->getContent();

        $relatedTools = Tool::query()
            ->published()
            ->when($post->category_id, fn ($q) => $q->where('category_id', $post->category_id))
            ->ordered()
            ->limit(4)
            ->get();

        $catSlug = $post->category?->slug ?? '';
        $coverPath = match (true) {
            str_contains($catSlug, 'ai') => '/assets/images/blog-ai.svg',
            str_contains($catSlug, 'dev') || str_contains($catSlug, 'seo') => '/assets/images/blog-dev.svg',
            default => '/assets/images/every-days-tool-og.png',
        };

        return view('frontend.blog.show', [
            'post' => $post,
            'renderedHtml' => $renderedHtml,
            'relatedTools' => $relatedTools,
            'seoMeta' => $seo->buildMeta([
                'title' => $post->meta_title ?: $post->title,
                'description' => $post->meta_description ?: $post->excerpt,
                'og_type' => 'article',
                'og_image' => \App\Support\Brand::assetUrl($coverPath),
                'published_time' => optional($post->published_at ?? $post->created_at)->toAtomString(),
                'modified_time' => $post->updated_at?->toAtomString(),
                'schemas' => [
                    $seo->articleSchema($post),
                    $seo->breadcrumbSchema([
                        ['name' => 'Home', 'url' => route('home')],
                        ['name' => 'Blog', 'url' => route('blog.index')],
                        ['name' => $post->title, 'url' => route('blog.show', $post->slug)],
                    ]),
                ],
            ]),
        ]);
    }

    public function about(SeoService $seo): View
    {
        return view('frontend.pages.about', [
            'seoMeta' => $seo->buildMeta([
                'title' => 'About Every Days Tool – Our Platform & Mission',
                'description' => 'Learn about Every Days Tool, an all-in-one online platform providing free calculators, AI utilities, converters, developer tools and productivity resources.',
            ]),
        ]);
    }

    public function contact(SeoService $seo): View
    {
        return view('frontend.pages.contact', [
            'seoMeta' => $seo->buildMeta([
                'title' => 'Contact Every Days Tool – Feedback & Support',
                'description' => 'Get in touch with Every Days Tool to suggest a new utility, report a calculation bug, or send general feedback.',
            ]),
        ]);
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
        ]);

        ContactMessage::query()->create(array_merge($validated, [
            'status' => 'new',
            'created_at' => now(),
        ]));

        return back()->with('status', 'Thank you! Your message has been received.');
    }

    public function privacy(SeoService $seo): View
    {
        return view('frontend.pages.privacy', [
            'seoMeta' => $seo->buildMeta([
                'title' => 'Privacy Policy',
                'description' => 'Read the Every Days Tool Privacy Policy covering data handling, local vs server tool execution, cookies, accounts and user privacy rights.',
            ]),
        ]);
    }

    public function terms(SeoService $seo): View
    {
        return view('frontend.pages.terms', [
            'seoMeta' => $seo->buildMeta([
                'title' => 'Terms and Conditions',
                'description' => 'Review the Every Days Tool Terms and Conditions for acceptable use of our free online calculators, utilities and developer tools.',
            ]),
        ]);
    }

    public function disclaimer(SeoService $seo): View
    {
        return view('frontend.pages.disclaimer', [
            'seoMeta' => $seo->buildMeta([
                'title' => 'Disclaimer',
                'description' => 'Important informational disclaimer regarding calculator results, financial estimates, technical utilities and third-party links on Every Days Tool.',
            ]),
        ]);
    }

    public function cookies(SeoService $seo): View
    {
        return view('frontend.pages.cookies', [
            'seoMeta' => $seo->buildMeta([
                'title' => 'Cookie Policy',
                'description' => 'Understand essential session cookies, theme preferences, and analytics consent controls on Every Days Tool.',
            ]),
        ]);
    }

    public function sitemap(): Response
    {
        $categories = Category::query()->active()->ordered()->get();
        $tools = Tool::query()->published()->ordered()->get();
        $posts = BlogPost::query()->published()->latest('published_at')->get();

        $xml = view('frontend.sitemap', compact('categories', 'tools', 'posts'))->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
