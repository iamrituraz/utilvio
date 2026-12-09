<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\SavedCalculation;
use App\Models\Tool;
use App\Services\UsageLimits\FairUseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load(['roles', 'preference']);

        $favoritesCount = $user->favoriteTools()->count();
        $savedCount = $user->savedCalculations()->count();
        $executionsCount = $user->toolUsageLogs()->count();
        $exportsCount = $user->toolExportLogs()->count();
        $apiKeysCount = $user->apiKeys()->where('status', 'active')->count();
        $unreadNotifications = $user->unreadNotifications()->count();

        $recentFavorites = $user->favoriteTools()->with('category')->limit(6)->get();
        $recentCalculations = $user->savedCalculations()->with('tool')->latest()->limit(5)->get();
        $recentHistory = $user->toolUsageLogs()->with('tool.category')->latest('created_at')->limit(6)->get();

        return view('dashboard.index', compact(
            'user',
            'favoritesCount',
            'savedCount',
            'executionsCount',
            'exportsCount',
            'apiKeysCount',
            'unreadNotifications',
            'recentFavorites',
            'recentCalculations',
            'recentHistory'
        ));
    }

    public function favorites(Request $request): View
    {
        $favorites = $request->user()
            ->favoriteTools()
            ->with('category')
            ->paginate(12);

        return view('dashboard.favorites', compact('favorites'));
    }

    public function removeFavorite(Tool $tool, Request $request): RedirectResponse
    {
        $request->user()->favoriteTools()->detach($tool->id);

        return back()->with('status', "Removed {$tool->name} from favorites.");
    }

    public function saved(Request $request): View
    {
        $query = $request->user()
            ->savedCalculations()
            ->with('tool.category')
            ->latest();

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where('title', 'like', "%{$search}%");
        }

        $calculations = $query->paginate(15)->withQueryString();

        return view('dashboard.saved', compact('calculations'));
    }

    public function deleteSaved(SavedCalculation $calculation): RedirectResponse
    {
        Gate::authorize('delete', $calculation);

        $calculation->delete();

        return back()->with('status', 'Saved calculation deleted.');
    }

    public function history(Request $request): View
    {
        $logs = $request->user()
            ->toolUsageLogs()
            ->with('tool.category')
            ->latest('created_at')
            ->paginate(20);

        return view('dashboard.history', compact('logs'));
    }

    public function exports(Request $request): View
    {
        $exports = $request->user()
            ->toolExportLogs()
            ->with('tool.category')
            ->latest('created_at')
            ->paginate(20);

        return view('dashboard.exports', compact('exports'));
    }

    public function usage(Request $request, FairUseService $fairUse): View
    {
        $user = $request->user();

        $dailyStats = $user->toolUsageLogs()
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as runs'))
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('day')
            ->get();

        $topTools = $user->toolUsageLogs()
            ->select('tool_id', DB::raw('COUNT(*) as runs'))
            ->with('tool')
            ->groupBy('tool_id')
            ->orderByDesc('runs')
            ->limit(5)
            ->get();

        $limitedTools = Tool::query()
            ->published()
            ->get()
            ->filter(fn ($t) => ! empty($t->calculation_config['fair_use_key']))
            ->map(function ($t) use ($fairUse, $user) {
                $allowance = $fairUse->checkAllowance($t, $user, 'user:'.$user->id);

                return ['tool' => $t, 'allowance' => $allowance];
            });

        return view('dashboard.usage', compact('dailyStats', 'topTools', 'limitedTools'));
    }
}
