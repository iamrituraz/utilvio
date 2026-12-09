<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'AI & LLM Tools',
                'slug' => 'ai-tools',
                'icon' => 'bot',
                'description' => 'API token estimators, agent ROI calculators, RAG vector cost planners, prompt comparators, and LLM utilities.',
                'meta_title' => 'Free AI & LLM Cost Calculators and Developer Tools',
                'meta_description' => 'Estimate AI API token costs, compare LLM pricing, plan RAG vector storage, and validate MCP configurations for free.',
                'sort_order' => 1,
            ],
            [
                'name' => 'Developer Utilities',
                'slug' => 'developer-tools',
                'icon' => 'code-2',
                'description' => 'Privacy-first formatters, schema generators, JWT debuggers, regex testers, cron testers, and network validators.',
                'meta_title' => 'Free Online Developer Utilities & Code Validators',
                'meta_description' => 'Format JSON, debug JWTs, lint .env files, test cron schedules, validate OpenAPI specs, and inspect webhooks online.',
                'sort_order' => 2,
            ],
            [
                'name' => 'E-Commerce & Business Calculators',
                'slug' => 'business-tools',
                'icon' => 'briefcase',
                'description' => 'Marketplace fee calculators, product margin estimators, SaaS revenue forecasts, break-even and GST/VAT calculators.',
                'meta_title' => 'Free E-Commerce & Business Financial Calculators',
                'meta_description' => 'Calculate Etsy, Amazon, and Shopify fees, profit margins, landed costs, SaaS revenue projections, and break-even points.',
                'sort_order' => 3,
            ],
            [
                'name' => 'Creator Economy',
                'slug' => 'creator-tools',
                'icon' => 'sparkles',
                'description' => 'Sponsorship rate calculators, influencer media kit generators, UGC pricing, engagement rate, and licensing calculators.',
                'meta_title' => 'Free Creator Economy & Influencer Pricing Calculators',
                'meta_description' => 'Price sponsorships, calculate engagement rates, generate creator media kits, and estimate affiliate commissions.',
                'sort_order' => 4,
            ],
            [
                'name' => 'SEO & Website Tools',
                'slug' => 'seo-tools',
                'icon' => 'search-check',
                'description' => 'Schema markup generators, SERP pixel width checkers, AI crawler checks, canonical validators, and Core Web Vitals analyzers.',
                'meta_title' => 'Free Technical SEO & Website Audit Tools',
                'meta_description' => 'Generate JSON-LD schema, preview SERP snippets, inspect canonical URLs, and check AI search visibility.',
                'sort_order' => 5,
            ],
            [
                'name' => 'Cloud & FinOps',
                'slug' => 'cloud-finops',
                'icon' => 'cloud',
                'description' => 'Cloud egress, GPU cloud, object storage comparisons (AWS S3 vs R2 vs B2 vs Bunny), Kubernetes, and database cost calculators.',
                'meta_title' => 'Free Cloud & FinOps Cost Calculators',
                'meta_description' => 'Compare cloud storage, egress, GPU compute, Kubernetes resources, CDN bandwidth, and database hosting costs.',
                'sort_order' => 6,
            ],
            [
                'name' => 'India Calculators',
                'slug' => 'india-calculators',
                'icon' => 'indian-rupee',
                'description' => 'Indian in-hand salary, freelancer tax, GST invoice, TDS, Home/Car/Personal EMI, SIP, FD/RD, and electricity calculators.',
                'meta_title' => 'Free India Finance, Tax, EMI & Utility Calculators',
                'meta_description' => 'Calculate Indian salary take-home pay, GST invoices, TDS, loan EMIs, SIP returns, and rooftop solar payback.',
                'sort_order' => 7,
            ],
            [
                'name' => 'Solar & Energy',
                'slug' => 'solar-energy',
                'icon' => 'sun',
                'description' => 'Solar rooftop payback, EV charging cost, and home battery backup calculators across global electricity tariffs.',
                'meta_title' => 'Free Solar Payback, EV Charging & Battery Calculators',
                'meta_description' => 'Estimate solar panel ROI, EV charging savings, and home battery backup capacity with regional tariffs.',
                'sort_order' => 8,
            ],
            [
                'name' => 'Productivity & Utilities',
                'slug' => 'productivity-utilities',
                'icon' => 'sliders-horizontal',
                'description' => 'Image converters, QR codes, PDF tools, Markdown editors, WCAG contrast checkers, timestamps, and unit converters.',
                'meta_title' => 'Free Online Productivity, File & Everyday Utilities',
                'meta_description' => 'Convert units, generate QR codes and UUIDs, test password entropy, diff JSON/text, and check WCAG contrast.',
                'sort_order' => 9,
            ],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(
                ['slug' => $category['slug']],
                array_merge($category, ['status' => 'active'])
            );
        }
    }
}
