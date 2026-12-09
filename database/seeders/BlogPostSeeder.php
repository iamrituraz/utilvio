<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class BlogPostSeeder extends Seeder
{
    public function run(): void
    {
        $authorId = User::query()->value('id');
        $categories = Category::query()->pluck('id', 'slug');

        $posts = [
            [
                'category_slug' => 'ai-tools',
                'title' => 'How to Estimate LLM API & Agent Loop Costs Before Production',
                'slug' => 'estimate-llm-api-and-agent-costs',
                'excerpt' => 'Learn how input/output token ratios, prompt caching, and multi-step agent retries affect your monthly AI inference bill.',
                'content' => "## Why Token Modeling Matters\n\nOutput tokens typically cost **3x to 5x** more than input tokens across modern LLM APIs. Multi-step AI agents compound input context on every reasoning step.\n\n### Practical Checklist\n\n- Measure average prompt + retrieval context tokens separately from completion tokens.\n- Account for prompt caching discounts on repeated system instructions.\n- Model a 10–15% retry/fallback overhead for tool-calling agents.",
                'meta_title' => 'How to Estimate LLM API & Agent Costs Accurately',
                'meta_description' => 'Practical methodology for forecasting OpenAI, Anthropic, Gemini, and multi-step AI agent token costs.',
            ],
            [
                'category_slug' => 'developer-tools',
                'title' => 'Privacy-First Debugging: JWT Decoding vs Cryptographic Verification',
                'slug' => 'jwt-decoding-vs-cryptographic-verification',
                'excerpt' => 'Understand why base64url decoding a JWT never proves authenticity and how to audit .env and webhook payloads safely.',
                'content' => "## Decoding Is Not Verification\n\nAnyone can base64url-decode the header and payload segments of a JSON Web Token. Trusting claims requires verifying the cryptographic signature against your secret or public key.\n\n### Best Practices\n\n- Always verify `alg` against an explicit allowlist.\n- Never paste production secrets into untrusted third-party loggers.\n- Use constant-time HMAC comparisons for webhook signatures.",
                'meta_title' => 'JWT Decoding vs Verification: Developer Security Guide',
                'meta_description' => 'Learn the critical security difference between decoding JWT claims and verifying HMAC/asymmetric signatures.',
            ],
            [
                'category_slug' => 'business-tools',
                'title' => 'E-Commerce Unit Economics: Marketplace Fees, Margin & Return Loss',
                'slug' => 'ecommerce-marketplace-fees-and-margin-guide',
                'excerpt' => 'How referral fees, payment processing, ad CPA, and return rates interact to determine true net order profit.',
                'content' => "## Beyond Gross Margin\n\nHeadline product margin often ignores marketplace referral fees, payment processing fixed fees, outbound shipping subsidies, and return write-offs.\n\n### Formula Summary\n\n- **Contribution Margin** = AOV - COGS - Platform Fees - Shipping - CPA\n- **Break-Even ROAS** = AOV / Max Allowable CPA",
                'meta_title' => 'E-Commerce Marketplace Fees, Margin & Return Loss Guide',
                'meta_description' => 'Model Etsy, Amazon, Shopify, and eBay fees alongside returns and ad CPA for accurate net profit.',
            ],
            [
                'category_slug' => 'india-calculators',
                'title' => 'New vs Old Tax Regime & Section 44ADA Guide for Indian Professionals',
                'slug' => 'india-new-vs-old-tax-regime-and-44ada-guide',
                'excerpt' => 'Compare take-home salary under India tax slabs, EPF deductions, and 50% presumptive taxation under Section 44ADA.',
                'content' => "## Choosing the Right Tax Path\n\nSalaried employees should compare the New Regime standard deduction and slab rates against Old Regime 80C/80D/HRA exemptions.\n\n### Freelancers & Consultants\n\nEligible Indian professionals with gross receipts up to statutory limits can evaluate **Section 44ADA** (50% presumptive taxable income) alongside GST LUT export benefits.",
                'meta_title' => 'India New vs Old Tax Regime & Section 44ADA Guide',
                'meta_description' => 'Compare Indian in-hand salary slabs, EPF, and Section 44ADA freelancer tax estimation.',
            ],
        ];

        foreach ($posts as $idx => $post) {
            BlogPost::query()->updateOrCreate(
                ['slug' => $post['slug']],
                [
                    'category_id' => $categories[$post['category_slug']] ?? null,
                    'author_id' => $authorId,
                    'title' => $post['title'],
                    'excerpt' => $post['excerpt'],
                    'content' => $post['content'],
                    'meta_title' => $post['meta_title'],
                    'meta_description' => $post['meta_description'],
                    'status' => 'published',
                    'published_at' => now()->subDays(4 - $idx),
                ]
            );
        }
    }
}
