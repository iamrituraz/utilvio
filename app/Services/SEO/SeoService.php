<?php

namespace App\Services\SEO;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\SiteSetting;
use App\Models\Tool;
use App\Support\Brand;

class SeoService
{
    public function buildMeta(array $overrides = []): array
    {
        $rawSiteName = (string) SiteSetting::getValue('site_name', config('brand.name', 'Every Days Tool'));
        $siteName = Brand::name(['site_name' => $rawSiteName]);

        $rawSuffix = (string) SiteSetting::getValue('meta_title_suffix', config('brand.seo.title_suffix', ' | '.$siteName));
        $suffix = Brand::normalize($rawSuffix);
        if (! str_contains($suffix, $siteName)) {
            $suffix = ' | '.$siteName;
        }

        $rawDefaultDesc = (string) SiteSetting::getValue(
            'default_meta_description',
            config('brand.seo.default_description')
        );
        $defaultDesc = Brand::normalize($rawDefaultDesc);

        $title = Brand::normalize((string) ($overrides['title'] ?? config('brand.seo.default_title', $siteName)));
        if (! str_contains($title, $siteName) && ($overrides['append_suffix'] ?? true)) {
            $title .= $suffix;
        }

        $description = Brand::normalize((string) ($overrides['description'] ?? $defaultDesc));
        $canonical = Brand::canonicalUrl($overrides['canonical'] ?? null);

        $schemas = $overrides['schemas'] ?? (isset($overrides['schema'])
            ? [$overrides['schema']]
            : [
                $this->websiteSchema($siteName),
                $this->organizationSchema($siteName),
                $this->webPageSchema($title, $description, $canonical),
            ]);

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => Brand::normalize((string) ($overrides['keywords'] ?? config('brand.seo.default_keywords'))),
            'canonical' => $canonical,
            'og_type' => $overrides['og_type'] ?? 'website',
            'og_site_name' => $siteName,
            'og_image' => $overrides['og_image'] ?? Brand::assetUrl((string) config('brand.seo.og_image', '/assets/images/every-days-tool-og.png')),
            'og_image_width' => $overrides['og_image_width'] ?? (int) config('brand.seo.og_image_width', 1200),
            'og_image_height' => $overrides['og_image_height'] ?? (int) config('brand.seo.og_image_height', 630),
            'og_locale' => $overrides['og_locale'] ?? config('brand.locale', 'en_US'),
            'published_time' => $overrides['published_time'] ?? null,
            'modified_time' => $overrides['modified_time'] ?? null,
            'robots' => $overrides['robots'] ?? (SiteSetting::getValue('robots_index', '1') === '1' ? 'index,follow' : 'noindex,nofollow'),
            'google_verification' => (string) (SiteSetting::getValue('google_site_verification', '') ?: config('brand.verification.google', '')),
            'bing_verification' => (string) (SiteSetting::getValue('bing_site_verification', '') ?: config('brand.verification.bing', '')),
            'ga4_measurement_id' => (string) (SiteSetting::getValue('ga4_measurement_id', '') ?: config('brand.analytics.ga4_measurement_id', '')),
            'schemas' => array_values(array_filter($schemas)),
        ];
    }

    public function buildToolTitle(Tool $tool): string
    {
        $siteName = Brand::name();
        if (! empty($tool->meta_title)) {
            $normalized = Brand::normalize($tool->meta_title);
            return str_contains($normalized, $siteName) ? $normalized : $normalized.' | '.$siteName;
        }

        $label = match ($tool->tool_type) {
            'calculator' => 'Free Online Calculator',
            'converter' => 'Free Online Converter',
            'generator' => 'Free Online Generator',
            default => 'Free Online Tool',
        };

        return "{$tool->name} – {$label} | {$siteName}";
    }

    public function buildToolDescription(Tool $tool): string
    {
        $siteName = Brand::name();
        if (! empty($tool->meta_description)) {
            return Brand::normalize($tool->meta_description);
        }

        $summary = rtrim(Brand::normalize((string) $tool->short_description), '.');
        $catName = $tool->category?->name;

        return $catName
            ? "{$summary}. Use the free {$tool->name} ({$catName}) on {$siteName} with instant results and exports."
            : "{$summary}. Use the free {$tool->name} on {$siteName} with instant online results.";
    }

    public function buildCategoryTitle(Category $category): string
    {
        $siteName = Brand::name();
        if (! empty($category->meta_title)) {
            $normalized = Brand::normalize($category->meta_title);
            return str_contains($normalized, $siteName) ? $normalized : $normalized.' | '.$siteName;
        }

        return "Free Online {$category->name} – Everyday Tools | {$siteName}";
    }

    public function buildCategoryDescription(Category $category): string
    {
        $siteName = Brand::name();
        if (! empty($category->meta_description)) {
            return Brand::normalize($category->meta_description);
        }

        return rtrim(Brand::normalize((string) $category->description), '.')." on {$siteName}.";
    }

    public function organizationSchema(string $siteName): array
    {
        $domain = Brand::canonicalDomain();

        return [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $siteName,
            'url' => $domain.'/',
            'logo' => $domain.(string) config('brand.seo.logo', '/assets/images/every-days-tool-logo.svg'),
            'description' => (string) config('brand.seo.default_description'),
        ];
    }

    public function websiteSchema(string $siteName): array
    {
        $domain = Brand::canonicalDomain();

        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $siteName,
            'url' => $domain.'/',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $domain.'/tools?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    public function webPageSchema(string $title, string $description, string $canonicalUrl): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $title,
            'description' => $description,
            'url' => $canonicalUrl,
            'inLanguage' => (string) config('brand.language', 'en'),
        ];
    }

    public function breadcrumbSchema(array $items): array
    {
        $list = [];
        foreach (array_values($items) as $index => $item) {
            $list[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => Brand::canonicalUrl($item['url']),
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }

    public function softwareApplicationSchema(Tool $tool): array
    {
        $appCategory = match ($tool->category?->slug) {
            'developer-tools', 'seo-tools', 'cloud-finops' => 'DeveloperApplication',
            'business-tools', 'india-calculators' => 'FinanceApplication',
            default => 'UtilitiesApplication',
        };

        return [
            '@context' => 'https://schema.org',
            '@type' => 'SoftwareApplication',
            'name' => $tool->name,
            'description' => $this->buildToolDescription($tool),
            'url' => Brand::canonicalUrl($tool->canonical_url ?: route('tools.show', $tool->slug)),
            'applicationCategory' => $appCategory,
            'operatingSystem' => 'Any',
            'isAccessibleForFree' => true,
            'offers' => [
                '@type' => 'Offer',
                'price' => '0',
                'priceCurrency' => 'USD',
            ],
        ];
    }

    public function faqSchema(array $faqs): ?array
    {
        if ($faqs === []) {
            return null;
        }

        $entities = [];
        foreach ($faqs as $faq) {
            if (! empty($faq['q']) && ! empty($faq['a'])) {
                $entities[] = [
                    '@type' => 'Question',
                    'name' => Brand::normalize((string) $faq['q']),
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => Brand::normalize((string) $faq['a']),
                    ],
                ];
            }
        }

        if ($entities === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }

    public function articleSchema(BlogPost $post): array
    {
        $siteName = Brand::name();
        $domain = Brand::canonicalDomain();

        return [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $post->title,
            'description' => Brand::normalize($post->excerpt ?: $post->meta_description),
            'mainEntityOfPage' => Brand::canonicalUrl(route('blog.show', $post->slug)),
            'image' => $domain.(string) config('brand.seo.og_image', '/assets/images/every-days-tool-og.png'),
            'datePublished' => optional($post->published_at ?? $post->created_at)->toAtomString(),
            'dateModified' => $post->updated_at?->toAtomString(),
            'author' => [
                '@type' => 'Person',
                'name' => $post->author?->name ?? $siteName.' Editorial',
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $siteName,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => $domain.(string) config('brand.seo.logo', '/assets/images/every-days-tool-logo.svg'),
                ],
            ],
        ];
    }
}
