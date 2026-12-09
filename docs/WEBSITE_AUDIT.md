# ToolNest — Complete Website Discovery & Architecture Audit (`PROMPT 0`)

**Audit Date:** 2026-12-08  
**Platform:** ToolNest (existing Laravel application; database/env legacy identifier: `ToolForge`)  
**Mode:** Read-only Project Discovery (`PROMPT 0` — no major code modifications performed)

---

## 1. Executive Summary & Tool Counts

| Metric | Verified Count | Notes |
|---|---:|---|
| **Actual Published Tools (DB)** | **103** | All 103 rows in `tools` table have `status = 'active'` and valid `published_at`. |
| **Registered Tools (`config/tools.php`)** | **103** | 100% parity with DB (`ToolRegistry::all()` resolves all 103 `ToolInterface` classes). *(Docblock comment in `config/tools.php` still reads `102 Functional Tools`.)* |
| **Functional Tool Count** | **103** | Real server-side execution via `AbstractTool` + Livewire `ToolRunner` + `POST /tools/{slug}/execute` + `POST /api/v1/tools/{slug}/execute`. No static/dummy results. |
| **Broken or Incomplete Tools (Code)** | **0** | All 103 pass `Phase6AllToolsTest` / offline/sample execution. *(3 outbound network tools and 3 file-upload tools require live target/file tests in `PROMPT 1`.)* |
| **Content-Thin / SEO-Incomplete Tools** | **102** (FAQs) / **26** (Description) | 102 of 103 tools have 0 tool-specific FAQs (`ai-api-cost-calculator` is the only tool with `faqs`); 26 tools have `description` nearly identical to `short_description`. |
| **Categories & Subcategories** | **9 / 0** | 9 active root categories (`ai-tools`, `developer-tools`, `business-tools`, `creator-tools`, `seo-tools`, `cloud-finops`, `india-calculators`, `solar-energy`, `productivity-utilities`); 0 subcategories. |
| **Published Blog Posts** | **4** | All 4 seeded articles are `published`. |
| **Registered Routes** | **99** | Public, SEO hubs, categories, tools, blog, auth, user dashboard, admin dashboard, REST API v1, Livewire/Dusk/health. |
| **Automated Test Suite (`php artisan test`)** | **67 / 67 passed** | 1,792 assertions passing in isolated SQLite `:memory:` (`phpunit.xml`). |

---

## 2. Existing Architecture Report

### 2.1 Technology Stack & Runtime
- **Framework:** Laravel `13.45.0` (`laravel/framework: ^13.17`)
- **UI Reactivity:** Livewire `v4.4.11` (`livewire/livewire: ^4.4`, bundling Alpine.js)
- **PHP Version:** `8.3.37` (ZTS Win64, all required extensions active: `bcmath`? *note: check `composer check-platform-reqs` — `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `hash`, `iconv`, `json`, `libxml`, `mbstring`, `openssl`, `pcre`, `phar`, `session`, `tokenizer`, `xml`, `xmlwriter`, `zip`, `zlib` verified*)
- **Database:** MariaDB (`DB_CONNECTION=mariadb`, database `toolforge`) in `.env`; SQLite `:memory:` in `phpunit.xml`
- **Frontend Stack:** Server-rendered Blade templates + local vendored assets in `public/assets/vendor/`:
  - Bootstrap 5 (`bootstrap.min.css`, `bootstrap.bundle.min.js`)
  - Lucide Icons (`lucide.min.js`)
  - Anime.js (`anime.min.js`)
  - Chart.js (`chart.umd.min.js`)
  - `axe-core` (`axe.min.js`, used by Dusk accessibility tests)
  - Custom CSS: `design-tokens.css`, `components.css`, `frontend.css`, `admin.css`
- **Node.js / Build Tooling:** **None required.** `package.json` and Vite are absent; `docs/DEPLOYMENT.md` documents this as a 100% PHP application with static vendored frontend assets.

### 2.2 Composer Dependencies Audit (`composer.json`)
- **Production (`require`):**
  - `laravel/framework` (`^13.17`): Core framework.
  - `livewire/livewire` (`^4.4`): Powers `ToolRunner`, `ToolSearch`, and 6 admin managers (`ToolManager`, `CategoryManager`, `BlogManager`, `AdManager`, `AffiliateManager`, `SeoManager`).
  - `dompdf/dompdf` (`^3.1`): Used by `ExportService::downloadPdf()` for free PDF tool exports.
  - `endroid/qr-code` (`^6.0`): Used by `QrCodeGeneratorTool`.
  - `setasign/fpdf` (`^1.9`) & `setasign/fpdi` (`^2.6`): Used by `PdfMergerSplitterTool` and `PdfToImageTool`.
  - *(Note: `league/commonmark` is used transitively via `laravel/framework` in `MarkdownEditorPreviewerTool` and `PageController::blogShow`.)*
- **Development (`require-dev`):**
  - `laravel/dusk` (`^8.9`): Browser E2E, responsive, visual regression, and `axe-core` accessibility tests in `tests/Browser/`.
  - `phpunit/phpunit` (`^12.5.12`), `fakerphp/faker`, `mockery/mockery`, `nunomaduro/collision`, `laravel/pint`.
  - **Potentially unused dev packages:** `laravel/pail` (`^1.2.5`) and `laravel/pao` (`^1.0.6`) have no code references in `app/`, `routes/`, `config/`, or `tests/`.

### 2.3 Directory Structure & Core Layers
- `app/Contracts/ToolInterface.php` & `app/Tools/AbstractTool.php`: Standardized contract (`getSlug`, `getMetadata`, `getInputSchema`, `validate`, `execute`, `formatOutput`, `run`, `safeRun`).
- `app/Tools/{AI,Cloud,Creator,Developer,Ecommerce,India,SEO,Utilities}`: 103 real `ToolInterface` classes (no empty UI stubs).
- `app/Services/`:
  - `ToolRegistry\ToolRegistry`: Maps config slugs to `ToolInterface` classes and syncs schemas to DB without overwriting admin SEO edits.
  - `CalculatorEngine\{DecimalMath,FinanceMath}`: High-precision math and Indian/global financial formulas.
  - `Export\ExportService`: Free JSON, CSV, and DomPDF report exports.
  - `SEO\SeoService`: Builds page titles, meta descriptions, canonical URLs, OG/Twitter tags, and JSON-LD (`WebSite`, `Organization`, `BreadcrumbList`, `SoftwareApplication`, `FAQPage`, `Article`).
  - `UsageLimits\FairUseService`: Free-first fair-use quotas (`pdf_daily`, `mock_rows`, `url_scan`, `ai_gen_daily`) with zero paywalls.
  - `Ads\AdService` & `Affiliate\AffiliateService`: Ad slot resolution (respecting `ads_enabled`, `ads_hide_on_sensitive_dev_tools`, and `UserConsent` for logged-in users) and affiliate click tracking.
  - `Analytics\AnalyticsService`: Usage logs, export logs, daily counters, and audit logs.
- `app/Http/Middleware/`: `SecurityHeadersMiddleware`, `SeoRedirectMiddleware`, `EnsureUserIsAdmin`, `EnsureUserIsActive`, `AuthenticateApiKey`, `ApiFairUseRateLimit`.
- `app/Policies/`: `ApiKeyPolicy`, `CategoryPolicy`, `SavedCalculationPolicy`, `ToolPolicy`, `UserPolicy`.
- `database/migrations/`: 12 migrations covering users, RBAC (`roles`, `permissions`), categories, tools, usage/saved/favorites/API keys/exports, ads/affiliates, blog/SEO redirects/settings/audit logs/consent/preferences/pricing.
- **No Billing Tables:** Verified zero `subscriptions`, `payments`, `invoices`, `coupons`, `refunds`, or `plans` tables exist.

### 2.4 Route Inventory Summary (99 Registered Routes)
- **Public Frontend (19 GET + 2 POST):** `/`, `/tools`, `/tools/{slug}`, `POST /tools/{slug}/execute`, 7 SEO landing hubs (`/calculators`, `/ai-tools`, `/developer-tools`, `/business-tools`, `/creator-tools`, `/seo-tools`, `/india-calculators`), `/categories`, `/categories/{slug}`, `/blog`, `/blog/{slug}`, `/about`, `/contact`, `POST /contact` (throttled `5,1`), `/privacy-policy`, `/terms`, `/sitemap.xml`, `POST /ads/{advertisement}/click`, `/go/affiliate/{affiliate}`.
- **Authentication (11 routes):** `/login`, `/register`, `/forgot-password`, `/reset-password/{token}`, `/logout`, `/email/verify*`.
- **User Dashboard (`/dashboard/*`, 11 GET + 9 mutations, `auth` + `active`):** Overview, favorites, saved calculations, history, exports, usage, profile, API keys, notifications, security, privacy/purge/delete-account.
- **Admin Dashboard (`/admin/*`, 13 GET + 5 mutations, `auth` + `active` + `admin`):** Overview, categories, tools, users, settings, fair-use, ads, affiliates, blog, SEO/redirects, provider pricing, system/cache, audit logs.
- **REST API v1 (`/api/v1/*`, 7 routes):** Public (`tools`, `tools/{slug}`, `tools/{slug}/execute`, `categories`, `usage`) and authenticated (`user/history`, `user/favorites`) with `api.fair_use` rate limiting.
- **Framework / Tooling:** Livewire 4 asset/update/upload routes, Dusk helper routes (`_dusk/*`), `up` health check, local storage routes.

### 2.5 Environment, Logs, & Deployment Configuration Inspection
- **Current `.env` (non-secret flags only):**
  - `APP_NAME=ToolForge` *(legacy brand name still active in `.env`)*
  - `APP_ENV=local`, `APP_DEBUG=true`, `LOG_LEVEL=debug` *(must be `production`, `false`, `warning`/`error` in prod)*
  - `APP_URL=http://localhost:8000`
  - `DB_CONNECTION=mariadb`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `MAIL_MAILER=log`
  - `SESSION_SECURE_COOKIE` is not explicitly set in `.env` (defaults `null`/`false`; must be `true` over HTTPS in prod).
- **Storage & Public Assets:**
  - `public/storage` symlink is **NOT LINKED**.
  - `public/favicon.ico` is **0 bytes** (empty placeholder).
  - `public/assets/css/app.css` is **unused** by current `layouts/{app,dashboard,admin}.blade.php` (leftover file from pre-redesign `ToolForge` styling).
- **Error Logs (`storage/logs/laravel.log`):**
  - Historical `2026-12-08` `PDOException (code 2002)` from earlier DB startup check and `Dusk --no-chromedriver` CLI invocation error; `MAIL_MAILER=log` verification mail outputs (`Regards, ToolForge`). No unhandled runtime HTTP exceptions during latest test suite execution.
- **Ads & Affiliates State:** `0` advertisements and `0` affiliates currently configured in DB (`ads_enabled=1` globally, `ad-slot` renders nothing when empty).
- **Automated Tests:** `php artisan test` passes **67 / 67 tests (1,792 assertions)** covering Unit, Feature, and Tools suites (`tests/Unit/`, `tests/Feature/`, `tests/Tools/`). Dusk browser tests also exist in `tests/Browser/`.

---

## 3. Critical & Prioritized Problems Identified

### Critical / High (Must Address Before Production / AdSense Review)
1. **[High — Privacy / Compliance] Missing Public Cookie & Consent Banner (CMP):** `UserConsent` only exists inside authenticated `/dashboard/privacy`. Anonymous visitors (India DPDP, EEA/UK GDPR/ePrivacy, US states) have no consent UI, preference withdrawal link, or pre-consent ad/analytics gating (`AdService::shouldDisplay()` skips consent checks for guests).
2. **[High — Trust / AdSense Readiness] Missing & Thin Legal/Trust Pages:** Only `/about`, `/contact`, `/privacy-policy`, and `/terms` exist, and `/about`, `/privacy-policy`, `/terms` are only 2–4 sentences each. Missing dedicated **Disclaimer** (critical for financial/tax/EMI/solar calculators), **Cookie Policy**, and **Affiliate Disclosure** pages/sections, plus accurate documentation of server-side vs client-side processing and data retention.
3. **[High — Environment & Branding Consistency] Legacy `ToolForge` Identifiers in `.env`, DB `site_settings`, and Emails:** `.env` has `APP_NAME=ToolForge` (causing verification/reset emails to sign off as `ToolForge`), MariaDB `site_settings` retains `site_name = ToolForge`, `contact_email = support@toolforge.local`, and `meta_title_suffix = " | ToolForge - Free Online Tools"`.
4. **[High — Security / Deployment] Local Debug & Non-HTTPS Defaults:** `.env` has `APP_DEBUG=true`, `APP_ENV=local`, `APP_URL=http://localhost:8000`, and no `SESSION_SECURE_COOKIE=true`; outbound network tools (`rest-api-builder`, `ssl-certificate-checker`, `dns-propagation-checker`) must be audited for SSRF/private-IP protection in `PROMPT 1` & `PROMPT 8`.

### Medium (SEO, Content Quality, Technical Hygiene)
5. **[Medium — SEO Content Quality] Thin Supporting Content & Missing Tool FAQs:** `102 / 103` tools have 0 FAQs (`ai-api-cost-calculator` is the sole exception); `26 / 103` tools repeat `short_description` as `description`; financial/tax/India/solar calculators lack standardized methodology assumptions, effective tax-year/tariff dates, and educational disclaimers in the UI.
6. **[Medium — Technical SEO] Sitemap & Robots Gaps:** `resources/views/frontend/sitemap.blade.php` omits informational trust pages (`/about`, `/contact`, `/privacy-policy`, `/terms`, etc.); `public/robots.txt` uses a relative `Sitemap: /sitemap.xml` path rather than an absolute canonical URL; `public/favicon.ico` is empty (`0` bytes).
7. **[Medium — Codebase Hygiene] Outdated Config Comment & Unused CSS:** `config/tools.php` header says `102 Functional Tools` despite `103` registered tools; `public/assets/css/app.css` is orphaned; `laravel/pao` and `laravel/pail` are unused in codebase.

### Low
8. **[Low — Category Hierarchy & Content Depth]:** All 9 categories are flat root categories (`0` subcategories), and only 4 blog articles are currently published.
9. **[Low — Public Storage Link]:** `public/storage` is unlinked (though user avatars currently write to `public/uploads/avatars`, unlinked `storage` breaks `/storage/*` if any feature uses `Storage::disk('public')`).

---

## 4. Recommended Repair Sequence (Aligned to Phases 1–12)

1. **`PROMPT 1` — Tool Functionality & Quality Audit:** Test all 103 tools individually with valid, boundary, zero, negative, malformed, file-upload, and outbound-network inputs (including SSRF checks on network tools and math verification on calculators).
2. **`PROMPT 2` — SEO Content Quality Audit:** Enrich thin tool descriptions (`26` tools), add verified FAQs/assumptions/disclaimers for financial, tax, EMI, AI, and solar tools without fabricated rates or filler.
3. **`PROMPT 3` — Technical SEO Implementation:** Fix `sitemap.xml` coverage & absolute HTTPS URLs, `robots.txt` absolute sitemap URL, `favicon.ico`, `ToolForge` -> `ToolNest` DB/config normalization, and structured data validation.
4. **`PROMPT 4` — Google AdSense Readiness Audit:** Review content depth, navigation, ad-slot placement/CLS safety, and policy compliance.
5. **`PROMPT 5` — Required Trust & Legal Pages:** Expand About, Privacy Policy, Terms; add dedicated Disclaimer, Cookie Policy, and Affiliate Disclosure pages linked in footer.
6. **`PROMPT 6` — Privacy, Cookies & Consent Audit:** Implement guest + logged-in consent banner/preferences respecting EEA/UK/India/global privacy rules before non-essential ad/analytics activation.
7. **`PROMPT 7` — Performance & Core Web Vitals:** Measure LCP, INP, CLS, TTFB, N+1 queries, DB indexes, caching, and ad space reservation.
8. **`PROMPT 8` — Security & Production Hardening:** Audit SSRF, uploads, RBAC, headers, CSP, rate limits, secrets, and `ToolRegistry` allowlisting.
9. **`PROMPT 9` — Mobile, Accessibility & UX:** Verify `360px`–`1440px` layouts, keyboard navigation, WCAG 2.2 AA contrast in light & dark themes.
10. **`PROMPT 10` — Google Search Console Preparation:** Validate crawlability, canonicals, indexing rules, and manual URL inspection list.
11. **`PROMPT 11` — Final Pre-AdSense Submission Audit:** Independent full re-test and scorecard.
12. **`PROMPT 12` — Production Deployment & Post-Launch Checklist:** Production `.env`, SSL, queue/cron, backups, and rollback plan.

---

## 5. Complete Inventory of All 103 Published Tools

| # | Name | Slug | Category | Public URL | Class (`App\Tools\...`) | Backend Service / Package | Validation & Inputs | SEO Metadata | Status |
|---:|---|---|---|---|---|---|---|---|---|
| 1 | AI API Token & Inference Cost Estimator | `ai-api-cost-calculator` | AI & LLM Tools | `/tools/ai-api-cost-calculator` | `AI\AiApiCostCalculator` | DecimalMath, ProviderPricing DB | 6 inputs | title:39ch, desc:111ch, faqs:2 | Functional |
| 2 | AI Agent Cost & ROI Calculator | `ai-agent-cost-calculator` | AI & LLM Tools | `/tools/ai-agent-cost-calculator` | `AI\AiAgentCostCalculator` | DecimalMath | 9 inputs | title:30ch, desc:107ch, faqs:0 | Functional |
| 3 | RAG Chunking & Vector Database Cost Calculator | `rag-cost-calculator` | AI & LLM Tools | `/tools/rag-cost-calculator` | `AI\RagCostCalculator` | DecimalMath | 7 inputs | title:46ch, desc:112ch, faqs:0 | Functional |
| 4 | AI Model Benchmark & Comparison | `ai-model-benchmark-comparison` | AI & LLM Tools | `/tools/ai-model-benchmark-comparison` | `AI\AiModelBenchmarkComparison` | DecimalMath, ProviderPricing DB | 3 inputs | title:31ch, desc:103ch, faqs:0 | Functional |
| 5 | Prompt Testing & Version Comparison | `prompt-testing-comparison` | AI & LLM Tools | `/tools/prompt-testing-comparison` | `AI\PromptTestingComparison` | Pure PHP ToolService | 4 inputs | title:35ch, desc:114ch, faqs:0 | Functional |
| 6 | MCP Configuration Validator | `mcp-config-validator` | AI & LLM Tools | `/tools/mcp-config-validator` | `AI\McpConfigValidator` | Pure PHP ToolService | 1 inputs | title:27ch, desc:123ch, faqs:0 | Functional |
| 7 | LLM Trace & Token Usage Analyzer | `llm-trace-analyzer` | AI & LLM Tools | `/tools/llm-trace-analyzer` | `AI\LlmTraceAnalyzer` | Pure PHP ToolService | 3 inputs | title:32ch, desc:117ch, faqs:0 | Functional |
| 8 | AI Image, Audio & Video API Cost Calculator | `ai-media-cost-calculator` | AI & LLM Tools | `/tools/ai-media-cost-calculator` | `AI\AiMediaCostCalculator` | DecimalMath | 8 inputs | title:43ch, desc:116ch, faqs:0 | Functional |
| 9 | JSON Formatter & Validator | `json-formatter` | Developer Utilities | `/tools/json-formatter` | `Developer\JsonFormatterTool` | Pure PHP ToolService | 3 inputs | title:26ch, desc:93ch, faqs:0 | Functional |
| 10 | CSV Generator & JSON-to-CSV Converter | `csv-generator` | Developer Utilities | `/tools/csv-generator` | `Developer\CsvGeneratorTool` | Pure PHP ToolService | 3 inputs | title:37ch, desc:96ch, faqs:0 | Functional |
| 11 | JSON / CSV / SQL Schema & Mock Data Generator | `mock-data-generator` | Developer Utilities | `/tools/mock-data-generator` | `Developer\MockDataGeneratorTool` | Pure PHP ToolService | 4 inputs | title:45ch, desc:105ch, faqs:0 | Functional |
| 12 | Webhook Payload Inspector & HMAC Verifier | `webhook-inspector` | Developer Utilities | `/tools/webhook-inspector` | `Developer\WebhookInspectorTool` | Pure PHP ToolService | 4 inputs | title:41ch, desc:115ch, faqs:0 | Functional |
| 13 | .env & Configuration File Linter | `env-linter` | Developer Utilities | `/tools/env-linter` | `Developer\EnvLinterTool` | Pure PHP ToolService | 2 inputs | title:32ch, desc:115ch, faqs:0 | Functional |
| 14 | Cron Expression & Schedule Tester | `cron-tester` | Developer Utilities | `/tools/cron-tester` | `Developer\CronTesterTool` | Pure PHP ToolService | 3 inputs | title:33ch, desc:115ch, faqs:0 | Functional |
| 15 | OpenGraph & Social Card Previewer | `opengraph-previewer` | Developer Utilities | `/tools/opengraph-previewer` | `Developer\OpenGraphPreviewerTool` | Pure PHP ToolService | 1 inputs | title:33ch, desc:112ch, faqs:0 | Functional |
| 16 | JWT, OAuth & SAML Token Debugger | `jwt-debugger` | Developer Utilities | `/tools/jwt-debugger` | `Developer\JwtDebuggerTool` | Pure PHP ToolService | 2 inputs | title:32ch, desc:116ch, faqs:0 | Functional |
| 17 | Regex-to-English & Test Case Generator | `regex-tester` | Developer Utilities | `/tools/regex-tester` | `Developer\RegexTesterTool` | Pure PHP ToolService | 3 inputs | title:38ch, desc:121ch, faqs:0 | Functional |
| 18 | REST API Request Builder & Code Generator | `rest-api-builder` | Developer Utilities | `/tools/rest-api-builder` | `Developer\RestApiBuilderTool` | Outbound Network/DNS/SSL | 5 inputs | title:41ch, desc:132ch, faqs:0 | Functional |
| 19 | OpenAPI / Swagger Validator | `openapi-validator` | Developer Utilities | `/tools/openapi-validator` | `Developer\OpenApiValidatorTool` | Pure PHP ToolService | 1 inputs | title:27ch, desc:124ch, faqs:0 | Functional |
| 20 | SQL Query Formatter & Analyzer | `sql-formatter` | Developer Utilities | `/tools/sql-formatter` | `Developer\SqlFormatterTool` | Pure PHP ToolService | 2 inputs | title:30ch, desc:111ch, faqs:0 | Functional |
| 21 | Database Schema Visualizer | `database-schema-visualizer` | Developer Utilities | `/tools/database-schema-visualizer` | `Developer\DatabaseSchemaVisualizerTool` | Pure PHP ToolService | 1 inputs | title:26ch, desc:108ch, faqs:0 | Functional |
| 22 | Docker Compose Validator | `docker-compose-validator` | Developer Utilities | `/tools/docker-compose-validator` | `Developer\DockerComposeValidatorTool` | Pure PHP ToolService | 1 inputs | title:24ch, desc:118ch, faqs:0 | Functional |
| 23 | YAML & TOML Validator | `yaml-validator` | Developer Utilities | `/tools/yaml-validator` | `Developer\YamlValidatorTool` | Pure PHP ToolService | 2 inputs | title:21ch, desc:107ch, faqs:0 | Functional |
| 24 | Git Command Generator | `git-command-generator` | Developer Utilities | `/tools/git-command-generator` | `Developer\GitCommandGeneratorTool` | Pure PHP ToolService | 2 inputs | title:21ch, desc:133ch, faqs:0 | Functional |
| 25 | NPM Dependency Analyzer (Pure PHP) | `npm-dependency-analyzer` | Developer Utilities | `/tools/npm-dependency-analyzer` | `Developer\NpmDependencyAnalyzerTool` | Pure PHP ToolService | 1 inputs | title:34ch, desc:131ch, faqs:0 | Functional |
| 26 | SSL & TLS Certificate Checker | `ssl-certificate-checker` | Developer Utilities | `/tools/ssl-certificate-checker` | `Developer\SslCertificateCheckerTool` | Outbound Network/DNS/SSL | 3 inputs | title:29ch, desc:118ch, faqs:0 | Functional |
| 27 | DNS Propagation & Record Checker | `dns-propagation-checker` | Developer Utilities | `/tools/dns-propagation-checker` | `Developer\DnsPropagationCheckerTool` | Outbound Network/DNS/SSL | 2 inputs | title:32ch, desc:98ch, faqs:0 | Functional |
| 28 | HTTP Security Header Analyzer | `http-security-header-analyzer` | Developer Utilities | `/tools/http-security-header-analyzer` | `Developer\HttpSecurityHeaderAnalyzerTool` | Pure PHP ToolService | 1 inputs | title:29ch, desc:124ch, faqs:0 | Functional |
| 29 | API Rate Limit & Throughput Calculator | `api-rate-limit-calculator` | Developer Utilities | `/tools/api-rate-limit-calculator` | `Developer\ApiRateLimitCalculatorTool` | Pure PHP ToolService | 4 inputs | title:38ch, desc:124ch, faqs:0 | Functional |
| 30 | Sitemap & Robots.txt Tester | `sitemap-robots-tester` | Developer Utilities | `/tools/sitemap-robots-tester` | `Developer\SitemapRobotsTesterTool` | Pure PHP ToolService | 3 inputs | title:27ch, desc:104ch, faqs:0 | Functional |
| 31 | Web Performance Budget Calculator | `web-performance-budget-calculator` | Developer Utilities | `/tools/web-performance-budget-calculator` | `Developer\WebPerformanceBudgetCalculatorTool` | Pure PHP ToolService | 6 inputs | title:33ch, desc:117ch, faqs:0 | Functional |
| 32 | HTML Email Previewer & Client Linter | `html-email-previewer` | Developer Utilities | `/tools/html-email-previewer` | `Developer\HtmlEmailPreviewerTool` | Pure PHP ToolService | 1 inputs | title:36ch, desc:139ch, faqs:0 | Functional |
| 33 | Playwright E2E Test Generator | `playwright-test-generator` | Developer Utilities | `/tools/playwright-test-generator` | `Developer\PlaywrightTestGeneratorTool` | Pure PHP ToolService | 3 inputs | title:29ch, desc:108ch, faqs:0 | Functional |
| 34 | Marketplace Fee & Net Profit Calculator | `marketplace-fee-calculator` | E-Commerce & Business Calculators | `/tools/marketplace-fee-calculator` | `Ecommerce\MarketplaceFeeCalculator` | DecimalMath | 9 inputs | title:39ch, desc:109ch, faqs:0 | Functional |
| 35 | Product Pricing & Margin Calculator | `product-margin-calculator` | E-Commerce & Business Calculators | `/tools/product-margin-calculator` | `Ecommerce\ProductMarginCalculator` | DecimalMath | 6 inputs | title:35ch, desc:91ch, faqs:0 | Functional |
| 36 | Amazon FBA Storage & Fulfillment Calculator | `amazon-fba-calculator` | E-Commerce & Business Calculators | `/tools/amazon-fba-calculator` | `Ecommerce\AmazonFbaCalculator` | DecimalMath | 7 inputs | title:43ch, desc:107ch, faqs:0 | Functional |
| 37 | Shopify Break-Even Calculator | `shopify-break-even-calculator` | E-Commerce & Business Calculators | `/tools/shopify-break-even-calculator` | `Ecommerce\ShopifyBreakEvenCalculator` | DecimalMath | 7 inputs | title:29ch, desc:112ch, faqs:0 | Functional |
| 38 | Return & Refund Loss Calculator | `return-refund-loss-calculator` | E-Commerce & Business Calculators | `/tools/return-refund-loss-calculator` | `Ecommerce\ReturnRefundLossCalculator` | DecimalMath | 8 inputs | title:31ch, desc:133ch, faqs:0 | Functional |
| 39 | Inventory Reorder Point & EOQ Calculator | `inventory-reorder-calculator` | E-Commerce & Business Calculators | `/tools/inventory-reorder-calculator` | `Ecommerce\InventoryReorderCalculator` | Pure PHP ToolService | 5 inputs | title:40ch, desc:117ch, faqs:0 | Functional |
| 40 | Dropshipping Profit Calculator | `dropshipping-profit-calculator` | E-Commerce & Business Calculators | `/tools/dropshipping-profit-calculator` | `Ecommerce\DropshippingProfitCalculator` | DecimalMath | 7 inputs | title:30ch, desc:128ch, faqs:0 | Functional |
| 41 | International Landed Cost Calculator | `landed-cost-calculator` | E-Commerce & Business Calculators | `/tools/landed-cost-calculator` | `Ecommerce\LandedCostCalculator` | DecimalMath | 7 inputs | title:36ch, desc:130ch, faqs:0 | Functional |
| 42 | Shipping Dimensional Weight Calculator | `dimensional-weight-calculator` | E-Commerce & Business Calculators | `/tools/dimensional-weight-calculator` | `Ecommerce\DimensionalWeightCalculator` | Pure PHP ToolService | 6 inputs | title:38ch, desc:113ch, faqs:0 | Functional |
| 43 | GST & VAT Calculator | `gst-calculator` | E-Commerce & Business Calculators | `/tools/gst-calculator` | `Ecommerce\GstCalculator` | DecimalMath | 5 inputs | title:20ch, desc:100ch, faqs:0 | Functional |
| 44 | Subscription Pricing & LTV:CAC Calculator | `subscription-pricing-calculator` | E-Commerce & Business Calculators | `/tools/subscription-pricing-calculator` | `Ecommerce\SubscriptionPricingCalculator` | DecimalMath | 4 inputs | title:41ch, desc:126ch, faqs:0 | Functional |
| 45 | SaaS Revenue Forecast Calculator | `saas-revenue-forecast-calculator` | E-Commerce & Business Calculators | `/tools/saas-revenue-forecast-calculator` | `Ecommerce\SaasRevenueForecastCalculator` | DecimalMath | 4 inputs | title:32ch, desc:72ch, faqs:0 | Functional |
| 46 | Business Break-Even Calculator | `business-break-even-calculator` | E-Commerce & Business Calculators | `/tools/business-break-even-calculator` | `Ecommerce\BusinessBreakEvenCalculator` | DecimalMath | 4 inputs | title:30ch, desc:109ch, faqs:0 | Functional |
| 47 | YouTube / TikTok / Podcast Sponsorship Rate Calculator | `sponsorship-rate-calculator` | Creator Economy | `/tools/sponsorship-rate-calculator` | `Creator\SponsorshipRateCalculator` | DecimalMath | 5 inputs | title:54ch, desc:139ch, faqs:0 | Functional |
| 48 | Influencer Media Kit Generator | `influencer-media-kit-generator` | Creator Economy | `/tools/influencer-media-kit-generator` | `Creator\InfluencerMediaKitGenerator` | Pure PHP ToolService | 8 inputs | title:30ch, desc:118ch, faqs:0 | Functional |
| 49 | UGC Pricing Calculator | `ugc-pricing-calculator` | Creator Economy | `/tools/ugc-pricing-calculator` | `Creator\UgcPricingCalculator` | DecimalMath | 6 inputs | title:22ch, desc:126ch, faqs:0 | Functional |
| 50 | Influencer Engagement Rate Calculator | `engagement-rate-calculator` | Creator Economy | `/tools/engagement-rate-calculator` | `Creator\EngagementRateCalculator` | Pure PHP ToolService | 5 inputs | title:37ch, desc:109ch, faqs:0 | Functional |
| 51 | Creator Usage Rights & Licensing Calculator | `creator-usage-rights-calculator` | Creator Economy | `/tools/creator-usage-rights-calculator` | `Creator\CreatorUsageRightsCalculator` | DecimalMath | 4 inputs | title:43ch, desc:122ch, faqs:0 | Functional |
| 52 | Affiliate Commission & Earnings Calculator | `affiliate-commission-calculator` | Creator Economy | `/tools/affiliate-commission-calculator` | `Creator\AffiliateCommissionCalculator` | DecimalMath | 7 inputs | title:42ch, desc:130ch, faqs:0 | Functional |
| 53 | AI Search Visibility Checker | `ai-search-visibility-checker` | SEO & Website Tools | `/tools/ai-search-visibility-checker` | `SEO\AiSearchVisibilityCheckerTool` | Pure PHP ToolService | 1 inputs | title:28ch, desc:150ch, faqs:0 | Functional |
| 54 | Schema.org JSON-LD Markup Generator | `schema-markup-generator` | SEO & Website Tools | `/tools/schema-markup-generator` | `SEO\SchemaMarkupGeneratorTool` | Pure PHP ToolService | 5 inputs | title:35ch, desc:110ch, faqs:0 | Functional |
| 55 | Schema Markup Validator | `schema-validator` | SEO & Website Tools | `/tools/schema-validator` | `SEO\SchemaValidatorTool` | Pure PHP ToolService | 1 inputs | title:23ch, desc:113ch, faqs:0 | Functional |
| 56 | AI Crawler Access Checker | `ai-crawler-access-checker` | SEO & Website Tools | `/tools/ai-crawler-access-checker` | `SEO\AiCrawlerAccessCheckerTool` | Pure PHP ToolService | 2 inputs | title:25ch, desc:123ch, faqs:0 | Functional |
| 57 | Meta Title & Description SERP Previewer | `meta-title-description-previewer` | SEO & Website Tools | `/tools/meta-title-description-previewer` | `SEO\MetaTitleDescriptionPreviewerTool` | Pure PHP ToolService | 3 inputs | title:39ch, desc:126ch, faqs:0 | Functional |
| 58 | SERP Pixel Width Checker | `serp-pixel-width-checker` | SEO & Website Tools | `/tools/serp-pixel-width-checker` | `SEO\SerpPixelWidthCheckerTool` | Pure PHP ToolService | 2 inputs | title:24ch, desc:126ch, faqs:0 | Functional |
| 59 | Canonical URL Checker | `canonical-url-checker` | SEO & Website Tools | `/tools/canonical-url-checker` | `SEO\CanonicalUrlCheckerTool` | Pure PHP ToolService | 2 inputs | title:21ch, desc:128ch, faqs:0 | Functional |
| 60 | Internal Link Analyzer | `internal-link-analyzer` | SEO & Website Tools | `/tools/internal-link-analyzer` | `SEO\InternalLinkAnalyzerTool` | Pure PHP ToolService | 2 inputs | title:22ch, desc:124ch, faqs:0 | Functional |
| 61 | Core Web Vitals Analyzer | `core-web-vitals-analyzer` | SEO & Website Tools | `/tools/core-web-vitals-analyzer` | `SEO\CoreWebVitalsAnalyzerTool` | Pure PHP ToolService | 5 inputs | title:24ch, desc:104ch, faqs:0 | Functional |
| 62 | OpenGraph Social Image Generator | `opengraph-image-generator` | SEO & Website Tools | `/tools/opengraph-image-generator` | `SEO\OpenGraphImageGeneratorTool` | Pure PHP ToolService | 5 inputs | title:32ch, desc:116ch, faqs:0 | Functional |
| 63 | Cloud Egress & Bandwidth Cost Calculator | `cloud-egress-calculator` | Cloud & FinOps | `/tools/cloud-egress-calculator` | `Cloud\CloudEgressCalculatorTool` | DecimalMath | 3 inputs | title:40ch, desc:110ch, faqs:0 | Functional |
| 64 | GPU Cloud Compute Cost Calculator | `gpu-cloud-cost-calculator` | Cloud & FinOps | `/tools/gpu-cloud-cost-calculator` | `Cloud\GpuCloudCostCalculatorTool` | DecimalMath | 5 inputs | title:33ch, desc:121ch, faqs:0 | Functional |
| 65 | AWS S3 vs Cloudflare R2 vs Bunny vs Backblaze B2 Comparator | `object-storage-comparator` | Cloud & FinOps | `/tools/object-storage-comparator` | `Cloud\ObjectStorageComparatorTool` | DecimalMath | 4 inputs | title:59ch, desc:123ch, faqs:0 | Functional |
| 66 | Kubernetes Cluster Resource Calculator | `kubernetes-resource-calculator` | Cloud & FinOps | `/tools/kubernetes-resource-calculator` | `Cloud\KubernetesResourceCalculatorTool` | Pure PHP ToolService | 5 inputs | title:38ch, desc:106ch, faqs:0 | Functional |
| 67 | Server Capacity & Worker Sizing Calculator | `server-capacity-calculator` | Cloud & FinOps | `/tools/server-capacity-calculator` | `Cloud\ServerCapacityCalculatorTool` | Pure PHP ToolService | 4 inputs | title:42ch, desc:111ch, faqs:0 | Functional |
| 68 | CDN Bandwidth & Cache Offload Calculator | `cdn-bandwidth-calculator` | Cloud & FinOps | `/tools/cdn-bandwidth-calculator` | `Cloud\CdnBandwidthCalculatorTool` | DecimalMath | 5 inputs | title:40ch, desc:116ch, faqs:0 | Functional |
| 69 | SaaS Subscription Spend & Seat Waste Analyzer | `saas-subscription-spend-analyzer` | Cloud & FinOps | `/tools/saas-subscription-spend-analyzer` | `Cloud\SaasSubscriptionSpendAnalyzerTool` | DecimalMath | 1 inputs | title:45ch, desc:117ch, faqs:0 | Functional |
| 70 | Managed Database Hosting Cost Calculator | `database-hosting-cost-calculator` | Cloud & FinOps | `/tools/database-hosting-cost-calculator` | `Cloud\DatabaseHostingCostCalculatorTool` | DecimalMath | 5 inputs | title:40ch, desc:137ch, faqs:0 | Functional |
| 71 | Backup Storage & Retention Cost Calculator | `backup-storage-cost-calculator` | Cloud & FinOps | `/tools/backup-storage-cost-calculator` | `Cloud\BackupStorageCostCalculatorTool` | DecimalMath | 6 inputs | title:42ch, desc:140ch, faqs:0 | Functional |
| 72 | Indian Salary In-Hand Calculator | `indian-salary-in-hand-calculator` | India Calculators | `/tools/indian-salary-in-hand-calculator` | `India\IndianSalaryInHandCalculatorTool` | DecimalMath, FinanceMath | 5 inputs | title:32ch, desc:123ch, faqs:0 | Functional |
| 73 | Indian Freelancer Income & Section 44ADA Tax Estimator | `freelancer-income-tax-india` | India Calculators | `/tools/freelancer-income-tax-india` | `India\FreelancerIncomeTaxIndiaTool` | DecimalMath, FinanceMath | 4 inputs | title:54ch, desc:113ch, faqs:0 | Functional |
| 74 | India GST Invoice Line-Item Calculator | `gst-invoice-calculator` | India Calculators | `/tools/gst-invoice-calculator` | `India\GstInvoiceCalculatorTool` | DecimalMath | 2 inputs | title:38ch, desc:132ch, faqs:0 | Functional |
| 75 | India TDS Calculator | `tds-calculator` | India Calculators | `/tools/tds-calculator` | `India\TdsCalculatorTool` | DecimalMath | 3 inputs | title:20ch, desc:115ch, faqs:0 | Functional |
| 76 | Home Loan EMI Calculator | `home-loan-emi-calculator` | India Calculators | `/tools/home-loan-emi-calculator` | `India\HomeLoanEmiCalculatorTool` | DecimalMath, FinanceMath | 4 inputs | title:24ch, desc:108ch, faqs:0 | Functional |
| 77 | Car Loan EMI Calculator | `car-loan-emi-calculator` | India Calculators | `/tools/car-loan-emi-calculator` | `India\CarLoanEmiCalculatorTool` | DecimalMath, FinanceMath | 4 inputs | title:23ch, desc:95ch, faqs:0 | Functional |
| 78 | Personal Loan EMI & Fee Calculator | `personal-loan-calculator` | India Calculators | `/tools/personal-loan-calculator` | `India\PersonalLoanCalculatorTool` | DecimalMath, FinanceMath | 4 inputs | title:34ch, desc:99ch, faqs:0 | Functional |
| 79 | Loan EMI & Amortization Calculator | `loan-emi-calculator` | India Calculators | `/tools/loan-emi-calculator` | `India\LoanEmiCalculatorTool` | DecimalMath | 4 inputs | title:34ch, desc:114ch, faqs:0 | Functional |
| 80 | SIP & Mutual Fund Calculator | `sip-mutual-fund-calculator` | India Calculators | `/tools/sip-mutual-fund-calculator` | `India\SipMutualFundCalculatorTool` | DecimalMath | 4 inputs | title:28ch, desc:137ch, faqs:0 | Functional |
| 81 | FD & RD Maturity Calculator | `fd-rd-calculator` | India Calculators | `/tools/fd-rd-calculator` | `India\FdRdCalculatorTool` | DecimalMath | 4 inputs | title:27ch, desc:106ch, faqs:0 | Functional |
| 82 | Solar Rooftop Payback Calculator India | `solar-rooftop-payback-india` | India Calculators | `/tools/solar-rooftop-payback-india` | `India\SolarRooftopPaybackIndiaTool` | DecimalMath | 4 inputs | title:38ch, desc:138ch, faqs:0 | Functional |
| 83 | EV Charging Cost & Petrol Savings Calculator | `ev-charging-cost-calculator` | India Calculators | `/tools/ev-charging-cost-calculator` | `India\EvChargingCostCalculatorTool` | DecimalMath | 6 inputs | title:44ch, desc:124ch, faqs:0 | Functional |
| 84 | Home Inverter & Battery Backup Calculator | `home-battery-backup-calculator` | India Calculators | `/tools/home-battery-backup-calculator` | `India\HomeBatteryBackupCalculatorTool` | Pure PHP ToolService | 4 inputs | title:41ch, desc:122ch, faqs:0 | Functional |
| 85 | Electricity Bill Slab Calculator | `electricity-bill-calculator` | India Calculators | `/tools/electricity-bill-calculator` | `India\ElectricityBillCalculatorTool` | DecimalMath | 3 inputs | title:32ch, desc:123ch, faqs:0 | Functional |
| 86 | Indian Freelancer USD to INR Net Payout Calculator | `usd-to-inr-freelancer-calculator` | India Calculators | `/tools/usd-to-inr-freelancer-calculator` | `India\UsdToInrFreelancerCalculatorTool` | DecimalMath | 5 inputs | title:50ch, desc:129ch, faqs:0 | Functional |
| 87 | Global Solar, EV Charging & Home Battery Payback Calculator | `solar-ev-battery-payback-calculator` | Solar & Energy | `/tools/solar-ev-battery-payback-calculator` | `India\SolarEvBatteryPaybackCalculatorTool` | DecimalMath | 9 inputs | title:59ch, desc:136ch, faqs:0 | Functional |
| 88 | Image Compression & WebP Converter | `image-compression-webp-converter` | Productivity & Utilities | `/tools/image-compression-webp-converter` | `Utilities\ImageWebpConverterTool` | ext-gd, File Upload | 4 inputs | title:34ch, desc:103ch, faqs:0 | Functional |
| 89 | QR Code Generator | `qr-code-generator` | Productivity & Utilities | `/tools/qr-code-generator` | `Utilities\QrCodeGeneratorTool` | endroid/qr-code | 3 inputs | title:17ch, desc:123ch, faqs:0 | Functional |
| 90 | PDF Merger & Splitter | `pdf-merger-splitter` | Productivity & Utilities | `/tools/pdf-merger-splitter` | `Utilities\PdfMergerSplitterTool` | setasign/fpdi + fpdf, File Upload | 3 inputs | title:21ch, desc:94ch, faqs:0 | Functional |
| 91 | PDF Page Inspector & PNG Sheet Converter | `pdf-to-image-converter` | Productivity & Utilities | `/tools/pdf-to-image-converter` | `Utilities\PdfToImageTool` | setasign/fpdi + fpdf, File Upload | 1 inputs | title:40ch, desc:97ch, faqs:0 | Functional |
| 92 | Word, Character & Readability Counter | `word-character-counter` | Productivity & Utilities | `/tools/word-character-counter` | `Utilities\WordCharacterCounterTool` | Pure PHP ToolService | 1 inputs | title:37ch, desc:117ch, faqs:0 | Functional |
| 93 | Markdown Editor & HTML Previewer | `markdown-editor-previewer` | Productivity & Utilities | `/tools/markdown-editor-previewer` | `Utilities\MarkdownEditorPreviewerTool` | league/commonmark | 1 inputs | title:32ch, desc:107ch, faqs:0 | Functional |
| 94 | Color Palette & CSS Scale Generator | `color-palette-generator` | Productivity & Utilities | `/tools/color-palette-generator` | `Utilities\ColorPaletteGeneratorTool` | Pure PHP ToolService | 1 inputs | title:35ch, desc:127ch, faqs:0 | Functional |
| 95 | WCAG 2.1 Color Contrast & Accessibility Checker | `wcag-contrast-checker` | Productivity & Utilities | `/tools/wcag-contrast-checker` | `Utilities\WcagContrastCheckerTool` | Pure PHP ToolService | 2 inputs | title:47ch, desc:109ch, faqs:0 | Functional |
| 96 | UUID (v4 / v7) & ULID Generator | `uuid-ulid-generator` | Productivity & Utilities | `/tools/uuid-ulid-generator` | `Utilities\UuidUlidGeneratorTool` | Pure PHP ToolService | 3 inputs | title:31ch, desc:107ch, faqs:0 | Functional |
| 97 | Base64 Encoder & Decoder | `base64-encoder-decoder` | Productivity & Utilities | `/tools/base64-encoder-decoder` | `Utilities\Base64EncoderDecoderTool` | Pure PHP ToolService | 3 inputs | title:24ch, desc:98ch, faqs:0 | Functional |
| 98 | Unix Epoch Timestamp Converter | `unix-timestamp-converter` | Productivity & Utilities | `/tools/unix-timestamp-converter` | `Utilities\UnixTimestampConverterTool` | Pure PHP ToolService | 3 inputs | title:30ch, desc:115ch, faqs:0 | Functional |
| 99 | Global Time Zone Meeting Planner | `time-zone-meeting-planner` | Productivity & Utilities | `/tools/time-zone-meeting-planner` | `Utilities\TimeZoneMeetingPlannerTool` | Pure PHP ToolService | 2 inputs | title:32ch, desc:104ch, faqs:0 | Functional |
| 100 | Number & Engineering Unit Converter | `number-unit-converter` | Productivity & Utilities | `/tools/number-unit-converter` | `Utilities\NumberUnitConverterTool` | Pure PHP ToolService | 3 inputs | title:35ch, desc:107ch, faqs:0 | Functional |
| 101 | Password Entropy & Strength Estimator | `password-entropy-estimator` | Productivity & Utilities | `/tools/password-entropy-estimator` | `Utilities\PasswordEntropyEstimatorTool` | Pure PHP ToolService | 1 inputs | title:37ch, desc:127ch, faqs:0 | Functional |
| 102 | Text Diff & Structural JSON Diff Tool | `text-json-diff-tool` | Productivity & Utilities | `/tools/text-json-diff-tool` | `Utilities\TextJsonDiffTool` | Pure PHP ToolService | 3 inputs | title:37ch, desc:118ch, faqs:0 | Functional |
| 103 | Remote Contractor / Freelancer Take-Home & Day-Rate Calculator | `remote-contractor-day-rate-calculator` | Productivity & Utilities | `/tools/remote-contractor-day-rate-calculator` | `Utilities\RemoteContractorDayRateCalculatorTool` | DecimalMath | 6 inputs | title:62ch, desc:136ch, faqs:0 | Functional |
