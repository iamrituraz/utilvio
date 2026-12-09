# ToolNest — Performance Report

## 1. Measured Browser Load & Paint Metrics (Headless Chrome @ `127.0.0.1:8000`)
Measured via Chrome `PerformanceNavigationTiming` and `PerformancePaintTiming` on the local single-process PHP dev server (`php artisan serve`):

| Page | TTFB | DOMContentLoaded | Load Event | First Contentful Paint (FCP) | Requests |
| --- | --- | --- | --- | --- | --- |
| Homepage (`/`) | 584 ms | 1,300 ms | 1,307 ms | 932 ms | 11 |
| All Tools (`/tools`) | 625 ms | 810 ms | 819 ms | 784 ms | 11 |
| Category (`/categories/ai-tools`) | 562 ms | 656 ms | 660 ms | 704 ms | 11 |
| Blog (`/blog`) | 513 ms | 622 ms | 624 ms | 652 ms | 11 |
| About (`/about`) | 504 ms | 579 ms | 582 ms | 584 ms | 11 |
| Contact (`/contact`) | 613 ms | 695 ms | 697 ms | 692 ms | 11 |
| Login (`/login`) | 631 ms | 731 ms | 734 ms | 720 ms | 11 |
| User Dashboard (`/dashboard`) | 951 ms | 1,060 ms | 1,062 ms | 1,056 ms | 10 |
| Admin Dashboard (`/admin`) | 1,859 ms | 2,111 ms | 2,112 ms | 2,072 ms | 10 |

*Note: Lighthouse CLI was not run because PowerShell script execution policy blocked `npm.ps1` and the local single-process `php artisan serve` dev server introduces ~500–630ms local TTFB overhead compared to PHP-FPM + OPcache.*

## 2. Static Asset Footprint (`public/assets/`)
- `bootstrap.min.css`: 232.8 KB
- `design-tokens.css`: 2.5 KB
- `components.css`: 7.4 KB
- `frontend.css`: 4.6 KB
- `admin.css`: 1.0 KB
- `app.js`: 5.0 KB
- `bootstrap.bundle.min.js`: 80.7 KB
- `lucide.min.js`: 357.8 KB
- `anime.min.js`: 17.4 KB
- `chart.umd.min.js`: 205.9 KB
- `og-default.svg`: 0.8 KB

## 3. Observations & Optimization Recommendations
1. **All assets are locally self-hosted** (no external CDN blocking or third-party font stalls), keeping requests per page low (10–11 total requests).
2. **Conditional Vendor Script Loading:** `chart.umd.min.js` (205.9 KB) and `anime.min.js` (17.4 KB) are loaded globally in `layouts/app.blade.php` even on pages without charts or hero animations (such as `/login`, `/about`, `/tools`). Moving `chart.umd.min.js` to `@push('scripts')` on tool/dashboard views that render charts and `anime.min.js` to the homepage will trim ~223 KB of JS parsing on non-chart pages.
3. **Production Caching & PHP-FPM/OPcache:** Deploy behind Nginx/Apache + PHP-FPM with OPcache enabled and run `php artisan config:cache`, `php artisan route:cache`, and `php artisan view:cache` to bring TTFB under ~50ms.
4. **Admin Dashboard Query Consolidation:** `/admin` had higher local TTFB (1,859 ms) due to multiple aggregate queries across users, tools, usage logs, counters, and audit logs; caching the 14-day trend and category counts for 60 seconds would speed up admin overview loads.
