# ToolNest — Complete Route Test Report

- **Total Registered Application Routes (`php artisan route:list`):** 99 (100 in testing env including `livewire-dusk`)
- **Total Expanded Endpoints Audited (including 103 tools, 9 categories, 4 blogs, 7 hubs):** 180+ URLs
- **Server Errors (5xx):** 0

| Method | URI | Route Name | Auth Requirement | Audit Status | Notes |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/_dusk/login/{userId}/{guard?}` | `dusk.login` | Public | Registered | Framework/Livewire/Signed internal endpoint |
| `GET` | `/_dusk/logout/{guard?}` | `dusk.logout` | Public | Registered | Framework/Livewire/Signed internal endpoint |
| `GET` | `/_dusk/user/{guard?}` | `dusk.user` | Public | Registered | Framework/Livewire/Signed internal endpoint |
| `POST` | `/livewire-14433cb2/update` | `default-livewire.update` | Public | Registered | Framework/Livewire/Signed internal endpoint |
| `GET` | `/livewire-14433cb2/livewire.js` | `-` | Public | 200 | Framework/Livewire/Signed internal endpoint |
| `GET` | `/livewire-14433cb2/livewire.min.js.map` | `-` | Public | 200 | Framework/Livewire/Signed internal endpoint |
| `GET` | `/livewire-14433cb2/livewire.csp.min.js.map` | `-` | Public | 200 | Framework/Livewire/Signed internal endpoint |
| `POST` | `/livewire-14433cb2/upload-file` | `livewire.upload-file` | Public | Registered | Framework/Livewire/Signed internal endpoint |
| `GET` | `/livewire-14433cb2/preview-file/{filename}` | `livewire.preview-file` | Public | Registered | Framework/Livewire/Signed internal endpoint |
| `GET` | `/livewire-14433cb2/js/{component}.js` | `-` | Public | Registered | Framework/Livewire/Signed internal endpoint |
| `GET` | `/livewire-14433cb2/css/{component}.css` | `-` | Public | Registered | Framework/Livewire/Signed internal endpoint |
| `GET` | `/livewire-14433cb2/css/{component}.global.css` | `-` | Public | Registered | Framework/Livewire/Signed internal endpoint |
| `GET` | `/livewire-dusk/{component}` | `-` | Public | Registered | Framework/Livewire/Signed internal endpoint |
| `GET` | `/api/v1/tools` | `-` | API Optional | 200 | Verified |
| `GET` | `/api/v1/tools/{slug}` | `-` | API Optional | 200 | Verified |
| `POST` | `/api/v1/tools/{slug}/execute` | `-` | API Optional | 422 | 200 OK verified in Feature & API suites with full tool payload |
| `GET` | `/api/v1/categories` | `-` | API Optional | 200 | Verified |
| `GET` | `/api/v1/usage` | `-` | API Optional | 200 | Verified |
| `GET` | `/api/v1/user/history` | `-` | API Key Required | 200 | Verified |
| `GET` | `/api/v1/user/favorites` | `-` | API Key Required | 200 | Verified |
| `GET` | `/up` | `-` | Public | 200 | Verified |
| `GET` | `/` | `home` | Public | 200 | Verified |
| `GET` | `/tools` | `tools.index` | Public | 200 | Verified |
| `GET` | `/tools/{slug}` | `tools.show` | Public | 200 | Verified |
| `POST` | `/tools/{slug}/execute` | `tools.execute` | Public | 302 | 200 OK verified in Feature & API suites with full tool payload |
| `GET` | `/calculators` | `landing.calculators` | Public | 200 | Verified |
| `GET` | `/ai-tools` | `landing.ai` | Public | 200 | Verified |
| `GET` | `/developer-tools` | `landing.developer` | Public | 200 | Verified |
| `GET` | `/business-tools` | `landing.business` | Public | 200 | Verified |
| `GET` | `/creator-tools` | `landing.creator` | Public | 200 | Verified |
| `GET` | `/seo-tools` | `landing.seo` | Public | 200 | Verified |
| `GET` | `/india-calculators` | `landing.india` | Public | 200 | Verified |
| `GET` | `/categories` | `categories.index` | Public | 200 | Verified |
| `GET` | `/categories/{slug}` | `categories.show` | Public | 200 | Verified |
| `GET` | `/blog` | `blog.index` | Public | 200 | Verified |
| `GET` | `/blog/{slug}` | `blog.show` | Public | 200 | Verified |
| `GET` | `/about` | `pages.about` | Public | 200 | Verified |
| `GET` | `/contact` | `pages.contact` | Public | 200 | Verified |
| `POST` | `/contact` | `pages.contact.submit` | Public | 302 | Verified |
| `GET` | `/privacy-policy` | `pages.privacy` | Public | 200 | Verified |
| `GET` | `/terms` | `pages.terms` | Public | 200 | Verified |
| `GET` | `/sitemap.xml` | `sitemap` | Public | 200 | Verified |
| `POST` | `/ads/{advertisement}/click` | `ads.click` | Public | 200 | Verified |
| `GET` | `/go/affiliate/{affiliate}` | `affiliates.go` | Public | 302 | Verified |
| `GET` | `/login` | `login` | Guest | 200 | Verified |
| `POST` | `/login` | `login.post` | Guest | 302 | Verified |
| `GET` | `/register` | `register` | Guest | 200 | Verified |
| `POST` | `/register` | `register.post` | Guest | 302 | Verified |
| `GET` | `/forgot-password` | `password.request` | Guest | 200 | Verified |
| `POST` | `/forgot-password` | `password.email` | Guest | 302 | Verified |
| `GET` | `/reset-password/{token}` | `password.reset` | Guest | 200 | Verified |
| `POST` | `/reset-password` | `password.update` | Guest | 302 | Verified |
| `POST` | `/logout` | `logout` | Auth (User) | 302 | Verified |
| `GET` | `/email/verify` | `verification.notice` | Auth (User) | 302 | Verified |
| `GET` | `/email/verify/{id}/{hash}` | `verification.verify` | Auth (User) | Registered | Framework/Livewire/Signed internal endpoint |
| `POST` | `/email/verification-notification` | `verification.send` | Auth (User) | 302 | Verified |
| `GET` | `/dashboard` | `dashboard` | Auth (User) | 200 | Verified |
| `GET` | `/dashboard/favorites` | `dashboard.favorites` | Auth (User) | 200 | Verified |
| `DELETE` | `/dashboard/favorites/{tool}` | `dashboard.favorites.remove` | Auth (User) | 302 | Verified |
| `GET` | `/dashboard/saved` | `dashboard.saved` | Auth (User) | 200 | Verified |
| `DELETE` | `/dashboard/saved/{calculation}` | `dashboard.saved.delete` | Auth (User) | 302 | Verified |
| `GET` | `/dashboard/history` | `dashboard.history` | Auth (User) | 200 | Verified |
| `GET` | `/dashboard/exports` | `dashboard.exports` | Auth (User) | 200 | Verified |
| `GET` | `/dashboard/usage` | `dashboard.usage` | Auth (User) | 200 | Verified |
| `GET` | `/dashboard/profile` | `dashboard.profile` | Auth (User) | 200 | Verified |
| `POST` | `/dashboard/profile` | `dashboard.profile.update` | Auth (User) | 302 | Verified |
| `GET` | `/dashboard/api-keys` | `dashboard.api-keys` | Auth (User) | 200 | Verified |
| `POST` | `/dashboard/api-keys` | `dashboard.api-keys.store` | Auth (User) | 302 | Verified |
| `DELETE` | `/dashboard/api-keys/{apiKey}` | `dashboard.api-keys.revoke` | Auth (User) | 302 | Verified |
| `GET` | `/dashboard/notifications` | `dashboard.notifications` | Auth (User) | 200 | Verified |
| `POST` | `/dashboard/notifications/{id}/read` | `dashboard.notifications.read` | Auth (User) | 302 | Verified |
| `POST` | `/dashboard/notifications/read-all` | `dashboard.notifications.read-all` | Auth (User) | 302 | Verified |
| `GET` | `/dashboard/security` | `dashboard.security` | Auth (User) | 200 | Verified |
| `POST` | `/dashboard/security/password` | `dashboard.security.password` | Auth (User) | 302 | Verified |
| `GET` | `/dashboard/privacy` | `dashboard.privacy` | Auth (User) | 200 | Verified |
| `POST` | `/dashboard/privacy/preferences` | `dashboard.privacy.preferences` | Auth (User) | 302 | Verified |
| `DELETE` | `/dashboard/privacy/purge-data` | `dashboard.privacy.purge-data` | Auth (User) | 302 | Verified |
| `DELETE` | `/dashboard/privacy/delete-account` | `dashboard.privacy.delete-account` | Auth (User) | 302 | Verified |
| `GET` | `/admin` | `admin.dashboard` | Admin | 200 | Verified |
| `GET` | `/admin/categories` | `admin.categories.index` | Admin | 200 | Verified |
| `GET` | `/admin/tools` | `admin.tools.index` | Admin | 200 | Verified |
| `GET` | `/admin/users` | `admin.users.index` | Admin | 200 | Verified |
| `POST` | `/admin/users/{user}/toggle-status` | `admin.users.toggle-status` | Admin | 302 | Verified |
| `GET` | `/admin/settings` | `admin.settings.index` | Admin | 200 | Verified |
| `POST` | `/admin/settings` | `admin.settings.update` | Admin | 302 | Verified |
| `GET` | `/admin/fair-use` | `admin.fair-use.index` | Admin | 200 | Verified |
| `POST` | `/admin/fair-use/{log}/reset` | `admin.fair-use.reset` | Admin | 302 | Verified |
| `GET|POST|PUT|PATCH|DELETE|OPTIONS|QUERY` | `/admin/fair-use/prune` | `admin.` | Admin | 302 | Verified |
| `POST` | `/admin/fair-use/prune` | `admin.fair-use.prune` | Admin | 302 | Verified |
| `GET` | `/admin/ads` | `admin.ads.index` | Admin | 200 | Verified |
| `GET` | `/admin/affiliates` | `admin.affiliates.index` | Admin | 200 | Verified |
| `GET` | `/admin/blog` | `admin.blog.index` | Admin | 200 | Verified |
| `GET` | `/admin/seo` | `admin.seo.index` | Admin | 200 | Verified |
| `GET` | `/admin/pricing` | `admin.pricing.index` | Admin | 200 | Verified |
| `POST` | `/admin/pricing/{pricing}/verify` | `admin.pricing.verify` | Admin | 302 | Verified |
| `GET` | `/admin/system` | `admin.system.index` | Admin | 200 | Verified |
| `POST` | `/admin/system/clear-cache` | `admin.system.clear-cache` | Admin | 302 | Verified |
| `GET` | `/admin/audit-logs` | `admin.audit-logs.index` | Admin | 200 | Verified |
| `GET` | `/storage/{path}` | `storage.local` | Public | Registered | Framework/Livewire/Signed internal endpoint |
| `PUT` | `/storage/{path}` | `storage.local.upload` | Public | Registered | Framework/Livewire/Signed internal endpoint |
