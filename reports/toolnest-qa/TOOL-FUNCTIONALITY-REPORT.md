# ToolNest — Complete Tool Functionality Report (All 103 Tools)

- **Total Registered & Seeded Tools:** 103
- **Valid Execution Pass Rate:** 103 / 103 (100%)
- **JSON / CSV / PDF Export Pass Rate:** 103 / 103 (100%)
- **Live Browser Workspace Verified (Chrome):** `loan-emi-calculator` (Chart.js + Copy Link + Reset), `json-formatter` (valid + invalid JSON), `base64-encoder-decoder` (`Hello ToolNest` -> `SGVsbG8gVG9vbE5lc3Q=`), `word-character-counter`, `password-entropy-estimator`, `number-unit-converter` (1 KM = 1,000 M), `html-email-previewer` (XSS payload stripped).

| # | Slug | Tool Name | Category | Type | Valid Run | Sample Output | JSON | CSV | PDF |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `ai-api-cost-calculator` | AI API Token & Inference Cost Estimator | `ai-tools` | `ai_tool` | PASS | Cost / Request: $0.000497 | PASS | PASS | PASS |
| 2 | `ai-agent-cost-calculator` | AI Agent Cost & ROI Calculator | `ai-tools` | `ai_tool` | PASS | Cost / Agent Run: $0.0825 | PASS | PASS | PASS |
| 3 | `rag-cost-calculator` | RAG Chunking & Vector Database Cost Calculator | `ai-tools` | `ai_tool` | PASS | Total Chunks: 88,887 | PASS | PASS | PASS |
| 4 | `ai-model-benchmark-comparison` | AI Model Benchmark & Comparison | `ai-tools` | `ai_tool` | PASS | Models Compared: 9 | PASS | PASS | PASS |
| 5 | `prompt-testing-comparison` | Prompt Testing & Version Comparison | `ai-tools` | `ai_tool` | PASS | Prompt A Tokens: 40 | PASS | PASS | PASS |
| 6 | `mcp-config-validator` | MCP Configuration Validator | `ai-tools` | `ai_tool` | PASS | Validation: Valid MCP Config | PASS | PASS | PASS |
| 7 | `llm-trace-analyzer` | LLM Trace & Token Usage Analyzer | `ai-tools` | `ai_tool` | PASS | Spans Analyzed: 3 | PASS | PASS | PASS |
| 8 | `ai-media-cost-calculator` | AI Image, Audio & Video API Cost Calculator | `ai-tools` | `ai_tool` | PASS | Monthly Multimodal Spend: $126.50 | PASS | PASS | PASS |
| 9 | `json-formatter` | JSON Formatter & Validator | `developer-tools` | `developer_utility` | PASS | Validation Status: Valid JSON | PASS | PASS | PASS |
| 10 | `csv-generator` | CSV Generator & JSON-to-CSV Converter | `developer-tools` | `developer_utility` | PASS | Rows Generated: 2 | PASS | PASS | PASS |
| 11 | `mock-data-generator` | JSON / CSV / SQL Schema & Mock Data Generator | `developer-tools` | `developer_utility` | PASS | Rows Generated: 10 | PASS | PASS | PASS |
| 12 | `webhook-inspector` | Webhook Payload Inspector & HMAC Verifier | `developer-tools` | `developer_utility` | PASS | Payload Format: Valid JSON | PASS | PASS | PASS |
| 13 | `env-linter` | .env & Configuration File Linter | `developer-tools` | `developer_utility` | PASS | Keys Parsed: 5 | PASS | PASS | PASS |
| 14 | `cron-tester` | Cron Expression & Schedule Tester | `developer-tools` | `developer_utility` | PASS | Cron Syntax: Valid | PASS | PASS | PASS |
| 15 | `opengraph-previewer` | OpenGraph & Social Card Previewer | `developer-tools` | `developer_utility` | PASS | Meta Tags Found: 4 | PASS | PASS | PASS |
| 16 | `jwt-debugger` | JWT, OAuth & SAML Token Debugger | `developer-tools` | `developer_utility` | PASS | Algorithm: HS256 | PASS | PASS | PASS |
| 17 | `regex-tester` | Regex-to-English & Test Case Generator | `developer-tools` | `developer_utility` | PASS | Regex Status: Valid PCRE | PASS | PASS | PASS |
| 18 | `rest-api-builder` | REST API Request Builder & Code Generator | `developer-tools` | `developer_utility` | PASS | HTTP Method: POST | PASS | PASS | PASS |
| 19 | `openapi-validator` | OpenAPI / Swagger Validator | `developer-tools` | `developer_utility` | PASS | Spec Status: Valid OpenAPI | PASS | PASS | PASS |
| 20 | `sql-formatter` | SQL Query Formatter & Analyzer | `developer-tools` | `developer_utility` | PASS | Query Type: SELECT | PASS | PASS | PASS |
| 21 | `database-schema-visualizer` | Database Schema Visualizer | `developer-tools` | `developer_utility` | PASS | Tables Parsed: 2 | PASS | PASS | PASS |
| 22 | `docker-compose-validator` | Docker Compose Validator | `developer-tools` | `developer_utility` | PASS | Compose Status: Valid Structure | PASS | PASS | PASS |
| 23 | `yaml-validator` | YAML & TOML Validator | `developer-tools` | `developer_utility` | PASS | Format: YAML | PASS | PASS | PASS |
| 24 | `git-command-generator` | Git Command Generator | `developer-tools` | `developer_utility` | PASS | Safety Level: Safe | PASS | PASS | PASS |
| 25 | `npm-dependency-analyzer` | NPM Dependency Analyzer (Pure PHP) | `developer-tools` | `developer_utility` | PASS | Package: sample-client | PASS | PASS | PASS |
| 26 | `ssl-certificate-checker` | SSL & TLS Certificate Checker | `developer-tools` | `developer_utility` | PASS | Subject CN: example.com | PASS | PASS | PASS |
| 27 | `dns-propagation-checker` | DNS Propagation & Record Checker | `developer-tools` | `developer_utility` | PASS | Domain: example.com | PASS | PASS | PASS |
| 28 | `http-security-header-analyzer` | HTTP Security Header Analyzer | `developer-tools` | `developer_utility` | PASS | Security Score: 65 / 100 | PASS | PASS | PASS |
| 29 | `api-rate-limit-calculator` | API Rate Limit & Throughput Calculator | `developer-tools` | `calculator` | PASS | Sustained RPS: 11.57 req/s | PASS | PASS | PASS |
| 30 | `sitemap-robots-tester` | Sitemap & Robots.txt Tester | `developer-tools` | `developer_utility` | PASS | Crawl Verdict: Allowed | PASS | PASS | PASS |
| 31 | `web-performance-budget-calculator` | Web Performance Budget Calculator | `developer-tools` | `calculator` | PASS | Total Page Weight: 560 KB | PASS | PASS | PASS |
| 32 | `html-email-previewer` | HTML Email Previewer & Client Linter | `developer-tools` | `developer_utility` | PASS | HTML Size: 0.22 KB | PASS | PASS | PASS |
| 33 | `playwright-test-generator` | Playwright E2E Test Generator | `developer-tools` | `developer_utility` | PASS | Steps Compiled: 4 | PASS | PASS | PASS |
| 34 | `marketplace-fee-calculator` | Marketplace Fee & Net Profit Calculator | `business-tools` | `ecommerce` | PASS | Gross Revenue: $50.00 | PASS | PASS | PASS |
| 35 | `product-margin-calculator` | Product Pricing & Margin Calculator | `business-tools` | `calculator` | PASS | Selling Price: $45.00 | PASS | PASS | PASS |
| 36 | `amazon-fba-calculator` | Amazon FBA Storage & Fulfillment Calculator | `business-tools` | `ecommerce` | PASS | Total Amazon Fees: $10.87 | PASS | PASS | PASS |
| 37 | `shopify-break-even-calculator` | Shopify Break-Even Calculator | `business-tools` | `ecommerce` | PASS | Contribution / Order: $18.73 | PASS | PASS | PASS |
| 38 | `return-refund-loss-calculator` | Return & Refund Loss Calculator | `business-tools` | `ecommerce` | PASS | Returned Orders / Mo: 180 | PASS | PASS | PASS |
| 39 | `inventory-reorder-calculator` | Inventory Reorder Point & EOQ Calculator | `business-tools` | `ecommerce` | PASS | Reorder Point (ROP): 504 units | PASS | PASS | PASS |
| 40 | `dropshipping-profit-calculator` | Dropshipping Profit Calculator | `business-tools` | `ecommerce` | PASS | Net Profit / Order: $13.20 | PASS | PASS | PASS |
| 41 | `landed-cost-calculator` | International Landed Cost Calculator | `business-tools` | `ecommerce` | PASS | Landed Cost / Unit: $13.52 | PASS | PASS | PASS |
| 42 | `dimensional-weight-calculator` | Shipping Dimensional Weight Calculator | `business-tools` | `ecommerce` | PASS | Billable Weight: 6 kg | PASS | PASS | PASS |
| 43 | `gst-calculator` | GST & VAT Calculator | `business-tools` | `calculator` | PASS | Net Amount: ₹10,000.00 | PASS | PASS | PASS |
| 44 | `subscription-pricing-calculator` | Subscription Pricing & LTV:CAC Calculator | `business-tools` | `calculator` | PASS | Gross Margin LTV: $1,004.50 | PASS | PASS | PASS |
| 45 | `saas-revenue-forecast-calculator` | SaaS Revenue Forecast Calculator | `business-tools` | `calculator` | PASS | Month 12 MRR: $49,445.32 | PASS | PASS | PASS |
| 46 | `business-break-even-calculator` | Business Break-Even Calculator | `business-tools` | `calculator` | PASS | Break-Even Units: 250 | PASS | PASS | PASS |
| 47 | `sponsorship-rate-calculator` | YouTube / TikTok / Podcast Sponsorship Rate Calculator | `creator-tools` | `creator` | PASS | Recommended Target Rate: $3,870.00 | PASS | PASS | PASS |
| 48 | `influencer-media-kit-generator` | Influencer Media Kit Generator | `creator-tools` | `creator` | PASS | Creator: Maya Lin (@mayabuilds) | PASS | PASS | PASS |
| 49 | `ugc-pricing-calculator` | UGC Pricing Calculator | `creator-tools` | `creator` | PASS | Total Package Quote: $1,962.50 | PASS | PASS | PASS |
| 50 | `engagement-rate-calculator` | Influencer Engagement Rate Calculator | `creator-tools` | `creator` | PASS | ER by Followers: 4% | PASS | PASS | PASS |
| 51 | `creator-usage-rights-calculator` | Creator Usage Rights & Licensing Calculator | `creator-tools` | `creator` | PASS | Base Creative Fee: $1,200.00 | PASS | PASS | PASS |
| 52 | `affiliate-commission-calculator` | Affiliate Commission & Earnings Calculator | `creator-tools` | `creator` | PASS | Monthly Clicks: 2,000 | PASS | PASS | PASS |
| 53 | `ai-search-visibility-checker` | AI Search Visibility Checker | `seo-tools` | `seo` | PASS | AI Visibility Score: 85 / 100 | PASS | PASS | PASS |
| 54 | `schema-markup-generator` | Schema.org JSON-LD Markup Generator | `seo-tools` | `seo` | PASS | Schema Type: SoftwareApplication | PASS | PASS | PASS |
| 55 | `schema-validator` | Schema Markup Validator | `seo-tools` | `seo` | PASS | Schema Validation: Valid JSON-LD | PASS | PASS | PASS |
| 56 | `ai-crawler-access-checker` | AI Crawler Access Checker | `seo-tools` | `seo` | PASS | AI Bots Allowed: 6 / 7 | PASS | PASS | PASS |
| 57 | `meta-title-description-previewer` | Meta Title & Description SERP Previewer | `seo-tools` | `seo` | PASS | Title Length: 62 chars (target 50â€“60) | PASS | PASS | PASS |
| 58 | `serp-pixel-width-checker` | SERP Pixel Width Checker | `seo-tools` | `seo` | PASS | Title Width: 520px / 580px | PASS | PASS | PASS |
| 59 | `canonical-url-checker` | Canonical URL Checker | `seo-tools` | `seo` | PASS | Canonical Status: Self-Referencing (Clean) | PASS | PASS | PASS |
| 60 | `internal-link-analyzer` | Internal Link Analyzer | `seo-tools` | `seo` | PASS | Total Links: 3 | PASS | PASS | PASS |
| 61 | `core-web-vitals-analyzer` | Core Web Vitals Analyzer | `seo-tools` | `seo` | PASS | Core Web Vitals Assessment: Passed (All Good) | PASS | PASS | PASS |
| 62 | `opengraph-image-generator` | OpenGraph Social Image Generator | `seo-tools` | `seo` | PASS | Dimensions: 1200 Ã— 630 px | PASS | PASS | PASS |
| 63 | `cloud-egress-calculator` | Cloud Egress & Bandwidth Cost Calculator | `cloud-finops` | `cloud` | PASS | Internet Egress / Mo: $891.00 | PASS | PASS | PASS |
| 64 | `gpu-cloud-cost-calculator` | GPU Cloud Compute Cost Calculator | `cloud-finops` | `cloud` | PASS | Cluster Hourly Rate: $5.73/hr | PASS | PASS | PASS |
| 65 | `object-storage-comparator` | AWS S3 vs Cloudflare R2 vs Bunny vs Backblaze B2 Comparator | `cloud-finops` | `cloud` | PASS | Lowest Total / Month: Cloudflare R2 ($37.95) | PASS | PASS | PASS |
| 66 | `kubernetes-resource-calculator` | Kubernetes Cluster Resource Calculator | `cloud-finops` | `cloud` | PASS | Recommended Worker Nodes: 5 nodes | PASS | PASS | PASS |
| 67 | `server-capacity-calculator` | Server Capacity & Worker Sizing Calculator | `cloud-finops` | `cloud` | PASS | Concurrent Requests: 30 | PASS | PASS | PASS |
| 68 | `cdn-bandwidth-calculator` | CDN Bandwidth & Cache Offload Calculator | `cloud-finops` | `cloud` | PASS | Total Edge Traffic: 4,394.5 GB | PASS | PASS | PASS |
| 69 | `saas-subscription-spend-analyzer` | SaaS Subscription Spend & Seat Waste Analyzer | `cloud-finops` | `cloud` | PASS | Monthly SaaS Spend: $1,790.00 | PASS | PASS | PASS |
| 70 | `database-hosting-cost-calculator` | Managed Database Hosting Cost Calculator | `cloud-finops` | `cloud` | PASS | Compute & Replicas / Mo: $525.60 | PASS | PASS | PASS |
| 71 | `backup-storage-cost-calculator` | Backup Storage & Retention Cost Calculator | `cloud-finops` | `cloud` | PASS | Total Backup Footprint: 935.0 GB | PASS | PASS | PASS |
| 72 | `indian-salary-in-hand-calculator` | Indian Salary In-Hand Calculator | `india-calculators` | `india` | PASS | Monthly In-Hand Salary: ₹124,372.53 | PASS | PASS | PASS |
| 73 | `freelancer-income-tax-india` | Indian Freelancer Income & Section 44ADA Tax Estimator | `india-calculators` | `india` | PASS | Taxable Profit: ₹1,200,000.00 | PASS | PASS | PASS |
| 74 | `gst-invoice-calculator` | India GST Invoice Line-Item Calculator | `india-calculators` | `india` | PASS | Taxable Subtotal: ₹67,000.00 | PASS | PASS | PASS |
| 75 | `tds-calculator` | India TDS Calculator | `india-calculators` | `india` | PASS | Applicable TDS Rate: 10% | PASS | PASS | PASS |
| 76 | `home-loan-emi-calculator` | Home Loan EMI Calculator | `india-calculators` | `india` | PASS | Monthly Home Loan EMI: ₹52,640.42 | PASS | PASS | PASS |
| 77 | `car-loan-emi-calculator` | Car Loan EMI Calculator | `india-calculators` | `india` | PASS | Monthly Car EMI: ₹19,835.90 | PASS | PASS | PASS |
| 78 | `personal-loan-calculator` | Personal Loan EMI & Fee Calculator | `india-calculators` | `india` | PASS | Monthly EMI: ₹16,726.81 | PASS | PASS | PASS |
| 79 | `loan-emi-calculator` | Loan EMI & Amortization Calculator | `india-calculators` | `calculator` | PASS | Monthly EMI: ₹43,391.16 | PASS | PASS | PASS |
| 80 | `sip-mutual-fund-calculator` | SIP & Mutual Fund Calculator | `india-calculators` | `india` | PASS | Total Invested: ₹5,719,046.70 | PASS | PASS | PASS |
| 81 | `fd-rd-calculator` | FD & RD Maturity Calculator | `india-calculators` | `india` | PASS | Total Deposited: ₹500,000.00 | PASS | PASS | PASS |
| 82 | `solar-rooftop-payback-india` | Solar Rooftop Payback Calculator India | `india-calculators` | `india` | PASS | PM Surya Ghar Subsidy: ₹78,000.00 | PASS | PASS | PASS |
| 83 | `ev-charging-cost-calculator` | EV Charging Cost & Petrol Savings Calculator | `india-calculators` | `india` | PASS | EV Charging Cost / Mo: ₹1,440.00 | PASS | PASS | PASS |
| 84 | `home-battery-backup-calculator` | Home Inverter & Battery Backup Calculator | `india-calculators` | `india` | PASS | Required Battery Capacity: 246 Ah (2.94 kWh) | PASS | PASS | PASS |
| 85 | `electricity-bill-calculator` | Electricity Bill Slab Calculator | `india-calculators` | `india` | PASS | Total Estimated Bill: ₹2,950.50 | PASS | PASS | PASS |
| 86 | `usd-to-inr-freelancer-calculator` | Indian Freelancer USD to INR Net Payout Calculator | `india-calculators` | `india` | PASS | Net INR Credited: ₹246,389.10 | PASS | PASS | PASS |
| 87 | `solar-ev-battery-payback-calculator` | Global Solar, EV Charging & Home Battery Payback Calculator | `solar-energy` | `energy` | PASS | Net Investment: $13,300.00 | PASS | PASS | PASS |
| 88 | `image-compression-webp-converter` | Image Compression & WebP Converter | `productivity-utilities` | `utility` | PASS | Original Size: 1.47 KB | PASS | PASS | PASS |
| 89 | `qr-code-generator` | QR Code Generator | `productivity-utilities` | `utility` | PASS | Encoded Length: 28 chars | PASS | PASS | PASS |
| 90 | `pdf-merger-splitter` | PDF Merger & Splitter | `productivity-utilities` | `utility` | PASS | Files Processed: 2 | PASS | PASS | PASS |
| 91 | `pdf-to-image-converter` | PDF Page Inspector & PNG Sheet Converter | `productivity-utilities` | `utility` | PASS | Total Pages: 1 | PASS | PASS | PASS |
| 92 | `word-character-counter` | Word, Character & Readability Counter | `productivity-utilities` | `utility` | PASS | Words: 23 | PASS | PASS | PASS |
| 93 | `markdown-editor-previewer` | Markdown Editor & HTML Previewer | `productivity-utilities` | `utility` | PASS | Rendered Words: 14 | PASS | PASS | PASS |
| 94 | `color-palette-generator` | Color Palette & CSS Scale Generator | `productivity-utilities` | `utility` | PASS | Swatches Generated: 6 | PASS | PASS | PASS |
| 95 | `wcag-contrast-checker` | WCAG 2.1 Color Contrast & Accessibility Checker | `productivity-utilities` | `utility` | PASS | Contrast Ratio: 6.29 : 1 | PASS | PASS | PASS |
| 96 | `uuid-ulid-generator` | UUID (v4 / v7) & ULID Generator | `productivity-utilities` | `utility` | PASS | Format: UUID4 | PASS | PASS | PASS |
| 97 | `base64-encoder-decoder` | Base64 Encoder & Decoder | `productivity-utilities` | `utility` | PASS | Input Size: 28 bytes | PASS | PASS | PASS |
| 98 | `unix-timestamp-converter` | Unix Epoch Timestamp Converter | `productivity-utilities` | `utility` | PASS | Unix Seconds: 1767225600 | PASS | PASS | PASS |
| 99 | `time-zone-meeting-planner` | Global Time Zone Meeting Planner | `productivity-utilities` | `utility` | PASS | Cities in 9–6 Window: 3 / 7 | PASS | PASS | PASS |
| 100 | `number-unit-converter` | Number & Engineering Unit Converter | `productivity-utilities` | `utility` | PASS | Input: 10 GB | PASS | PASS | PASS |
| 101 | `password-entropy-estimator` | Password Entropy & Strength Estimator | `productivity-utilities` | `utility` | PASS | Entropy: 164.2 bits | PASS | PASS | PASS |
| 102 | `text-json-diff-tool` | Text Diff & Structural JSON Diff Tool | `productivity-utilities` | `utility` | PASS | Diff Mode: JSON | PASS | PASS | PASS |
| 103 | `remote-contractor-day-rate-calculator` | Remote Contractor / Freelancer Take-Home & Day-Rate Calculator | `productivity-utilities` | `calculator` | PASS | Required Day Rate (8h): $764.29/day | PASS | PASS | PASS |
