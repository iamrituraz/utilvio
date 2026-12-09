# ToolNest — Security Audit Report

## 1. Security Controls Verified
- **CSRF Protection:** Enabled on all state-changing web routes (`POST`, `PUT`, `PATCH`, `DELETE`).
- **Security Headers (`SecurityHeadersMiddleware`):** Verified `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, and `Content-Security-Policy`.
- **SQL Injection Prevention:** Eloquent parameterized queries tested with `' OR 1=1 --; DROP TABLE tools;` on `/tools?q=...` and `/api/v1/tools?q=...` (`SecurityAuditTest`).
- **RBAC & Access Control:** Guest access to `/dashboard` and `/admin` redirects to `/login`; authenticated member access to all 13 `/admin/*` GET routes returns `403 Forbidden`; suspended user login is blocked.
- **Privacy on Sensitive Tools:** `EnvLinterTool` and `PasswordEntropyEstimatorTool` inputs are excluded from `tool_usage_logs` and `audit_logs` (`SecurityAuditTest`).
- **File Upload Validation:** Avatar upload rejects non-image files (e.g. `.php`) via MIME/extension validation.
- **Affiliate Open Redirect Prevention:** `MonetizationController::redirectAffiliate` validates `status === 'active'` and `^https?://` scheme.
- **Free-First Architecture:** Confirmed zero billing/subscription/paywall tables (`subscriptions`, `payments`, `invoices`, `coupons`, `refunds`, `plans`).

## 2. Vulnerabilities Found & Remediated
1. **[P0/P1] Stored/Reflected DOM XSS in `HtmlEmailPreviewerTool` (`app/Tools/Developer/HtmlEmailPreviewerTool.php`):**
   - **Finding:** `strip_tags($html, ...)` preserved HTML event attributes (`onerror`, `onload`, `onclick`) and `javascript:`/`vbscript:`/`data:` URIs, which `tool-runner.blade.php` rendered via `{!! $formatted['preview_html'] !!}`. Confirmed in live Chrome that `<img src="x" onerror="window.__tnXss=true">` persisted its `onerror` attribute in the DOM.
   - **Remediation:** Added `sanitizePreviewHtml()` using `DOMDocument` to remove all `on*` event attributes, disallowed attributes, dangerous CSS `style` expressions (`expression(...)`, `javascript:`, `@import`), and non-`http(s)`/`mailto:` URIs in `href`/`src`. Verified in Chrome (`onerror_attr_in_dom: false`) and added regression test `test_html_email_previewer_strips_event_handlers_and_javascript_urls`.
2. **[P2] Unenforced API Key Scopes in REST API v1 (`app/Http/Controllers/Api/V1/ToolApiController.php`):**
   - **Finding:** API keys stored `scopes` (`tools:read`, `tools:execute`, `history:read`), but `ToolApiController` did not verify scopes, allowing a `tools:read`-only key to execute tools and read user history/favorites.
   - **Remediation:** Added `enforceScope()` checks on `tools`, `show`, `execute`, `userHistory`, and `userFavorites` returning HTTP `403 insufficient_scope` when the key lacks the required scope. Added regression test `test_api_key_scopes_are_enforced`.
3. **[P2] Post-Login Redirect of Non-Admin User to `/admin` (403):**
   - **Finding:** If a guest visited `/admin` and then logged in as a non-admin member, `AuthController::login()` honored `url.intended = /admin`, immediately landing the user on a 403 page.
   - **Remediation:** Cleared `/admin` intended URLs for non-admin users in `AuthController::login()` and added regression test `test_non_admin_user_is_not_redirected_to_admin_after_login`.

## 3. Environment & Production Hardening Recommendations
- Local `.env` currently runs with `APP_ENV=local` and `APP_DEBUG=true` (appropriate for local dev/QA, must be set to `APP_ENV=production` and `APP_DEBUG=false` before production deployment).
- Note `Content-Security-Policy` in `SecurityHeadersMiddleware.php` currently includes `'unsafe-inline' 'unsafe-eval'` to support Livewire v4 / Alpine expressions; tightening with CSP nonces is recommended as a future hardening step.
