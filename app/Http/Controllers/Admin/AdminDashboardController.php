<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdClick;
use App\Models\Advertisement;
use App\Models\Affiliate;
use App\Models\AffiliateClick;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\ProviderPricing;
use App\Models\RateLimitLog;
use App\Models\SiteSetting;
use App\Models\Tool;
use App\Models\ToolUsageCounter;
use App\Models\ToolUsageLog;
use App\Models\User;
use App\Services\Analytics\AnalyticsService;
use App\Services\UsageLimits\FairUseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_users' => User::query()->count(),
            'active_users' => User::query()->where('status', 'active')->count(),
            'new_registrations_30d' => User::query()->where('created_at', '>=', now()->subDays(30))->count(),
            'total_tools' => Tool::query()->count(),
            'published_tools' => Tool::query()->published()->count(),
            'total_categories' => Category::query()->count(),
            'total_executions' => ToolUsageLog::query()->count(),
            'guest_executions' => ToolUsageLog::query()->whereNull('user_id')->count(),
            'daily_active_visitors' => ToolUsageLog::query()->where('created_at', '>=', now()->subDay())->distinct('session_id')->count('session_id'),
            'monthly_active_visitors' => ToolUsageLog::query()->where('created_at', '>=', now()->subDays(30))->distinct('session_id')->count('session_id'),
            'ad_impressions' => (int) Advertisement::query()->sum('impressions'),
            'ad_clicks' => AdClick::query()->count(),
            'affiliate_clicks' => AffiliateClick::query()->count(),
            'verified_affiliate_revenue' => (float) Affiliate::query()->sum('verified_revenue'),
        ];

        $mostUsedTools = Tool::query()
            ->with('category')
            ->withCount('usageLogs')
            ->orderByDesc('usage_logs_count')
            ->limit(5)
            ->get();

        $recentActivities = AuditLog::query()
            ->with('user')
            ->latest('created_at')
            ->limit(10)
            ->get();

        $categoryDistribution = Category::query()
            ->withCount('tools')
            ->ordered()
            ->get()
            ->map(fn ($c) => ['name' => $c->name, 'count' => $c->tools_count]);

        $usageTrend = ToolUsageCounter::query()
            ->select('usage_date', DB::raw('SUM(total_executions) as executions'), DB::raw('SUM(total_views) as views'))
            ->where('usage_date', '>=', now()->subDays(13)->toDateString())
            ->groupBy('usage_date')
            ->orderBy('usage_date')
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'mostUsedTools',
            'recentActivities',
            'categoryDistribution',
            'usageTrend'
        ));
    }

    public function categories(): View
    {
        return view('admin.categories.index');
    }

    public function tools(): View
    {
        return view('admin.tools.index');
    }

    public function users(Request $request): View
    {
        $query = User::query()->with('roles');

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $users = $query->latest()->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function toggleUserStatus(User $user, Request $request, AnalyticsService $analytics): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot suspend your own account.');
        }

        $newStatus = $user->status === 'active' ? 'suspended' : 'active';
        $user->update(['status' => $newStatus]);

        $analytics->recordAudit(
            $request->user()->id,
            'user.status_changed',
            User::class,
            $user->id,
            $request,
            ['status' => $newStatus]
        );

        return back()->with('status', "User {$user->email} marked as {$newStatus}.");
    }

    public function settings(): View
    {
        $settings = SiteSetting::query()->pluck('setting_value', 'setting_key')->toArray();

        return view('admin.settings.index', compact('settings'));
    }

    public function updateSettings(Request $request, AnalyticsService $analytics): RedirectResponse
    {
        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:100'],
            'site_tagline' => ['required', 'string', 'max:240'],
            'contact_email' => ['required', 'email', 'max:160'],
            'fair_use_enabled' => ['required', 'in:0,1'],
            'pdf_daily_guest' => ['required', 'integer', 'min:1', 'max:500'],
            'pdf_daily_user' => ['required', 'integer', 'min:1', 'max:1000'],
            'mock_rows_guest' => ['required', 'integer', 'min:10', 'max:10000'],
            'mock_rows_user' => ['required', 'integer', 'min:10', 'max:50000'],
            'url_scan_guest' => ['required', 'integer', 'min:1', 'max:100'],
            'url_scan_user' => ['required', 'integer', 'min:1', 'max:500'],
            'ai_gen_daily_guest' => ['nullable', 'integer', 'min:1', 'max:500'],
            'ai_gen_daily_user' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'api_rpm_guest' => ['nullable', 'integer', 'min:5', 'max:1000'],
            'api_rpm_user' => ['nullable', 'integer', 'min:5', 'max:2000'],
            'affiliate_disclosure' => ['required', 'string', 'max:400'],
        ]);

        $groupMap = [
            'site_name' => 'general',
            'site_tagline' => 'general',
            'contact_email' => 'general',
            'fair_use_enabled' => 'fair_use',
            'pdf_daily_guest' => 'fair_use',
            'pdf_daily_user' => 'fair_use',
            'mock_rows_guest' => 'fair_use',
            'mock_rows_user' => 'fair_use',
            'url_scan_guest' => 'fair_use',
            'url_scan_user' => 'fair_use',
            'ai_gen_daily_guest' => 'fair_use',
            'ai_gen_daily_user' => 'fair_use',
            'api_rpm_guest' => 'fair_use',
            'api_rpm_user' => 'fair_use',
            'affiliate_disclosure' => 'monetization',
        ];

        foreach ($validated as $key => $value) {
            if ($value !== null) {
                SiteSetting::setValue($key, $value, $groupMap[$key] ?? 'general');
            }
        }

        $analytics->recordAudit($request->user()->id, 'settings.updated', null, null, $request);

        return back()->with('status', 'Settings saved successfully.');
    }

    public function fairUse(): View
    {
        $logs = RateLimitLog::query()->latest('created_at')->paginate(25);
        $settings = SiteSetting::query()->where('setting_group', 'fair_use')->pluck('setting_value', 'setting_key')->toArray();

        return view('admin.fair-use.index', compact('logs', 'settings'));
    }

    public function resetFairUseLog(RateLimitLog $log, Request $request, FairUseService $fairUse, AnalyticsService $analytics): RedirectResponse
    {
        $key = $log->limit_key;
        $fairUse->resetLog($log);
        $analytics->recordAudit($request->user()->id, 'fair_use.reset', RateLimitLog::class, null, $request, ['limit_key' => $key]);

        return back()->with('status', 'Fair-use quota window reset.');
    }

    public function pruneFairUse(Request $request, FairUseService $fairUse, AnalyticsService $analytics): RedirectResponse
    {
        $count = $fairUse->pruneExpiredLogs();
        $analytics->recordAudit($request->user()->id, 'fair_use.pruned', null, null, $request, ['deleted' => $count]);

        return back()->with('status', "Pruned {$count} expired fair-use log(s).");
    }

    public function ads(): View
    {
        return view('admin.ads.index');
    }

    public function affiliates(): View
    {
        return view('admin.affiliates.index');
    }

    public function blog(): View
    {
        return view('admin.blog.index');
    }

    public function seo(): View
    {
        return view('admin.seo.index');
    }

    public function pricing(): View
    {
        $rates = ProviderPricing::query()->with('source')->orderBy('provider')->orderBy('model_or_tier')->paginate(25);

        return view('admin.pricing.index', compact('rates'));
    }

    public function verifyPricing(ProviderPricing $pricing, Request $request, AnalyticsService $analytics): RedirectResponse
    {
        $validated = $request->validate([
            'input_cost_per_unit' => ['required', 'numeric', 'min:0'],
            'output_cost_per_unit' => ['required', 'numeric', 'min:0'],
            'effective_date' => ['required', 'date'],
        ]);

        $pricing->update([
            'input_cost_per_unit' => $validated['input_cost_per_unit'],
            'output_cost_per_unit' => $validated['output_cost_per_unit'],
            'effective_date' => $validated['effective_date'],
            'verified_at' => now(),
        ]);

        $analytics->recordAudit($request->user()->id, 'pricing.verified', ProviderPricing::class, $pricing->id, $request);

        return back()->with('status', "Updated and verified pricing for {$pricing->provider} {$pricing->model_or_tier}.");
    }

    public function system(): View
    {
        $dbVersion = 'Unknown';
        try {
            $row = DB::selectOne('SELECT VERSION() AS v');
            $dbVersion = $row->v ?? 'Unknown';
        } catch (\Throwable) {
        }

        $info = [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'db_driver' => config('database.default'),
            'db_version' => $dbVersion,
            'cache_driver' => config('cache.default'),
            'queue_driver' => config('queue.default'),
            'pending_jobs' => Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0,
            'failed_jobs' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0,
            'storage_writable' => is_writable(storage_path('logs')),
            'env' => app()->environment(),
            'debug' => config('app.debug'),
        ];

        return view('admin.system.index', compact('info'));
    }

    public function clearCaches(Request $request, AnalyticsService $analytics): RedirectResponse
    {
        Artisan::call('optimize:clear');
        Artisan::call('tools:cleanup-temp');
        $analytics->recordAudit($request->user()->id, 'system.caches_cleared', null, null, $request);

        return back()->with('status', 'Application caches cleared and expired temporary uploads cleaned.');
    }

    public function auditLogs(): View
    {
        $logs = AuditLog::query()->with('user')->latest('created_at')->paginate(30);

        return view('admin.audit-logs.index', compact('logs'));
    }
}
