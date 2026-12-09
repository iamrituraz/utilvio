# ToolNest — Bug Fix Log

## Bug #1 (P0 — Security / XSS): Unsanitized HTML Event Handlers & URIs in `HtmlEmailPreviewerTool`
- **Root Cause:** `strip_tags($html, ...)` preserved `onerror`, `onload`, `onclick` attributes and `javascript:`/`vbscript:`/`data:` URLs, rendered raw via `{!! $formatted['preview_html'] !!}` in `tool-runner.blade.php`.
- **Files Modified:** `app/Tools/Developer/HtmlEmailPreviewerTool.php`, `tests/Feature/SecurityAuditTest.php`
- **Fix Applied:** Added `DOMDocument`-based `sanitizePreviewHtml()` stripping all `on*` event attributes, disallowed attributes, unsafe `href`/`src` schemes, and dangerous CSS `style` expressions; added regression test.
- **Retest Result:** Verified in live Chrome (`onerror_attr_in_dom: false`) and PHPUnit (`test_html_email_previewer_strips_event_handlers_and_javascript_urls` PASS).

## Bug #2 (P1 — Functional / Form Submission): HTML5 `stepMismatch` Blocking Numeric Tool Forms
- **Root Cause:** `tool-runner.blade.php` rendered `step="{{ $field['step'] ?? 'any' }}"` alongside `min="1"` (e.g., `LoanEmiCalculatorTool` had `min="1"` and `step="100"` with default `2500000`), causing browsers to silently block form submission on valid numbers.
- **Files Modified:** `resources/views/livewire/frontend/tool-runner.blade.php`
- **Fix Applied:** Enforced `step="any"` for `type="number"` inputs while retaining `min`/`max` and full server-side Laravel validation.
- **Retest Result:** `loan-emi-calculator` now executes cleanly in Chrome (`Monthly EMI ₹43,391.16`, Chart.js doughnut rendered, Reset verified).

## Bug #3 (P1 — UI Styling): Broken `.btn-tf-primary` Buttons & `.tf-card` Containers Across 27+ Views
- **Root Cause:** Auth (`forgot-password`, `reset-password`, `verify-email`), static pages (`about`, `contact`, `privacy`, `terms`), all 10 User Dashboard subpages, and all Admin/Livewire pages used `.tf-card` / `.btn-tf-primary` from unreferenced `app.css`.
- **Files Modified:** `resources/views/frontend/pages/*.blade.php`, `resources/views/auth/*.blade.php`, `resources/views/dashboard/*.blade.php`, `resources/views/admin/**/*.blade.php`, `resources/views/livewire/admin/*.blade.php`, `public/assets/css/components.css`
- **Fix Applied:** Migrated all views to `.tn-card` / `.btn-tn-primary` and added backwards-compatible CSS aliases in `components.css`.
- **Retest Result:** Confirmed 0 unstyled buttons/cards across all 53 browser-inspected pages.

## Bug #4 (P1 — CSS & Accessibility): Dark Mode Contrast Violations & Missing Design System Classes
- **Root Cause:** `design-tokens.css` did not override `--bs-link-color`, `.text-primary`, `.text-body-secondary`, or `.badge.text-bg-light` in `[data-bs-theme="dark"]`, and `.btn-tn-soft` / `.tn-nav-link` used `#155EEF` on dark navy (`2.32:1`–`3.47:1` contrast). Additionally, `.tn-icon-btn`, `.tn-brand-text`, `.tn-input`, `.tn-hero-accent`, `.tn-stat-card` flex, and `[x-cloak]` were missing.
- **Files Modified:** `public/assets/css/design-tokens.css`, `public/assets/css/components.css`, `public/assets/css/frontend.css`
- **Fix Applied:** Added accessible dark-mode tokens (`#93C5FD` links/soft text, dark slate `.badge.text-bg-light`), `.tn-icon-btn`, `.tn-brand-text`, `.tn-input`, `.tn-hero-accent`, `.tn-stat-card` flex, and `[x-cloak]`.
- **Retest Result:** `axe-core` WCAG 2.0/2.1 AA reported **0 critical/serious violations** across all 5 tested pages in both Light and Dark themes.

## Bug #5 (P2 — JS Helpers & Theme Toggle): Theme Icon Not Swapping & Share Button Missing Feedback
- **Root Cause:** `app.js` mutated `data-lucide` after Lucide replaced `<i>` with `<svg>`, and `ToolForgeUI.sharePage` omitted `buttonEl` when falling back to `copyText`.
- **Files Modified:** `public/assets/js/app.js`
- **Fix Applied:** Rebuilt `<i data-lucide="sun|moon">` before `lucide.createIcons()`, forwarded `buttonEl` in `sharePage`, added `execCommand('copy')` fallback, and added `[data-toggle-password]` handler.
- **Retest Result:** Verified `sun_icon_swapped: true` and `password_visibility_toggle: PASS` in Chrome.

## Bug #6 (P2 — Security / Authorization): API Key Scopes Never Enforced
- **Root Cause:** `ToolApiController` ignored `$apiKey->scopes`, allowing `tools:read`-only keys to execute tools or read user history.
- **Files Modified:** `app/Http/Controllers/Api/V1/ToolApiController.php`, `tests/Feature/SecurityAuditTest.php`
- **Fix Applied:** Added `enforceScope()` returning `403 insufficient_scope` when key lacks required scope.
- **Retest Result:** Verified via `test_api_key_scopes_are_enforced` (PASS).

## Bug #7 (P2 — Auth UX): Non-Admin Redirected to `/admin` (403) After Login
- **Root Cause:** `AuthController::login()` honored `url.intended = /admin` even for non-admin users.
- **Files Modified:** `app/Http/Controllers/Auth/AuthController.php`, `tests/Feature/SecurityAuditTest.php`
- **Fix Applied:** Cleared `/admin` intended URLs for non-admin users before `redirect()->intended(route('dashboard'))`.
- **Retest Result:** Verified in Chrome (`member_login_redirect: PASS`) and PHPUnit.

## Bug #8 (P2 — Tool Correctness): `NumberUnitConverterTool` Silently Fell Back on Unknown Unit
- **Root Cause:** `$factors[$u] ?? reset($factors)` silently converted unknown units as base unit.
- **Files Modified:** `app/Tools/Utilities/NumberUnitConverterTool.php`
- **Fix Applied:** Threw `ValidationException` listing supported units for unsupported `from_unit` values.
- **Retest Result:** Verified `1 KM` -> `1,000 M` in Chrome and 103/103 tools pass in backend audit.

## Bug #9 (P2 — SEO & Branding): Remaining `ToolForge` Branding & Missing Auth/404 Page Titles
- **Files Modified:** `public/assets/images/og-default.svg`, `app/Services/SEO/SeoService.php`, `app/Livewire/Admin/SeoManager.php`, `resources/views/frontend/pages/{about,terms}.blade.php`, `resources/views/admin/settings/index.blade.php`, `database/seeders/SiteSettingSeeder.php`, `app/Http/Controllers/Auth/AuthController.php`, `resources/views/errors/404.blade.php`, and 18 Tool classes in `app/Tools/`.
- **Retest Result:** Verified 0 `ToolForge` references in `<title>`, `<meta>`, JSON-LD, public pages, and tool example inputs.

## Bug #10 (P2/P3 — Responsive & Auth UX): Mobile Hero Search Icon Stacking, Admin Chart Clipping, Password Visibility Toggle & Free Badge
- **Files Modified:** `resources/views/frontend/home.blade.php`, `public/assets/css/frontend.css`, `resources/views/admin/dashboard.blade.php`, `resources/views/auth/{login,register,reset-password}.blade.php`, `resources/views/components/tool-card.blade.php`
- **Retest Result:** Confirmed clean mobile hero search (`home_mobile.png`), unclipped admin chart (`admin_desktop.png`), working password toggle, and `Free` badges on all tool cards.
