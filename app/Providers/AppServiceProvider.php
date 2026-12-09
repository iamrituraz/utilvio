<?php

namespace App\Providers;

use App\Models\ApiKey;
use App\Models\Category;
use App\Models\SavedCalculation;
use App\Models\SiteSetting;
use App\Models\Tool;
use App\Models\User;
use App\Policies\ApiKeyPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\SavedCalculationPolicy;
use App\Policies\ToolPolicy;
use App\Policies\UserPolicy;
use App\Services\ToolRegistry\ToolRegistry;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ToolRegistry::class, function ($app) {
            return new ToolRegistry($app);
        });
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Tool::class, ToolPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(SavedCalculation::class, SavedCalculationPolicy::class);
        Gate::policy(ApiKey::class, ApiKeyPolicy::class);

        View::composer('*', function ($view) {
            static $sharedSettings = null;
            static $navCategories = null;

            if ($sharedSettings === null) {
                try {
                    if (Schema::hasTable('site_settings')) {
                        $sharedSettings = SiteSetting::query()
                            ->pluck('setting_value', 'setting_key')
                            ->toArray();
                    } else {
                        $sharedSettings = [];
                    }
                } catch (\Throwable) {
                    $sharedSettings = [];
                }
            }

            if ($navCategories === null) {
                try {
                    if (Schema::hasTable('categories')) {
                        $navCategories = Category::query()
                            ->active()
                            ->roots()
                            ->ordered()
                            ->get();
                    } else {
                        $navCategories = collect();
                    }
                } catch (\Throwable) {
                    $navCategories = collect();
                }
            }

            $view->with('siteSettings', $sharedSettings);
            $view->with('navCategories', $navCategories);
        });
    }
}
