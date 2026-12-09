<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\MonetizationController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Frontend\ToolController;
use App\Http\Controllers\Frontend\UserAccountController;
use App\Http\Controllers\Frontend\UserDashboardController;
use Illuminate\Support\Facades\Route;

// Public Homepage & Core Directory
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/tools', [ToolController::class, 'index'])->name('tools.index');
Route::get('/tools/{slug}', [ToolController::class, 'show'])->name('tools.show');
Route::post('/tools/{slug}/execute', [ToolController::class, 'execute'])->name('tools.execute');

// SEO Category Landing Hubs (closure-free for route:cache)
Route::get('/calculators', [ToolController::class, 'hub'])->defaults('categorySlug', 'business-tools')->defaults('heading', 'Free Online Calculators')->defaults('lead', 'Financial, tax, EMI, cloud FinOps, and business calculators.')->name('landing.calculators');
Route::get('/ai-tools', [ToolController::class, 'hub'])->defaults('categorySlug', 'ai-tools')->defaults('heading', 'Free AI & LLM Tools')->defaults('lead', 'Token estimators, agent ROI calculators, RAG cost planners, and MCP validators.')->name('landing.ai');
Route::get('/developer-tools', [ToolController::class, 'hub'])->defaults('categorySlug', 'developer-tools')->defaults('heading', 'Free Developer Utilities')->defaults('lead', 'Privacy-first formatters, validators, JWT debuggers, and network tools.')->name('landing.developer');
Route::get('/business-tools', [ToolController::class, 'hub'])->defaults('categorySlug', 'business-tools')->defaults('heading', 'E-Commerce & Business Calculators')->defaults('lead', 'Marketplace fees, margins, landed costs, and SaaS forecasts.')->name('landing.business');
Route::get('/creator-tools', [ToolController::class, 'hub'])->defaults('categorySlug', 'creator-tools')->defaults('heading', 'Creator Economy Tools')->defaults('lead', 'Sponsorship pricing, media kits, UGC rates, and engagement calculators.')->name('landing.creator');
Route::get('/seo-tools', [ToolController::class, 'hub'])->defaults('categorySlug', 'seo-tools')->defaults('heading', 'SEO & Website Tools')->defaults('lead', 'Schema generators, SERP width checkers, canonical and crawler audits.')->name('landing.seo');
Route::get('/india-calculators', [ToolController::class, 'hub'])->defaults('categorySlug', 'india-calculators')->defaults('heading', 'India Finance & Utility Calculators')->defaults('lead', 'In-hand salary, GST invoice, TDS, EMI, SIP, FD/RD, and solar payback.')->name('landing.india');

// Categories & Blog & Pages
Route::get('/categories', [PageController::class, 'categoriesIndex'])->name('categories.index');
Route::get('/categories/{slug}', [PageController::class, 'categoriesShow'])->name('categories.show');
Route::get('/blog', [PageController::class, 'blogIndex'])->name('blog.index');
Route::get('/blog/{slug}', [PageController::class, 'blogShow'])->name('blog.show');
Route::get('/about', [PageController::class, 'about'])->name('pages.about');
Route::get('/contact', [PageController::class, 'contact'])->name('pages.contact');
Route::post('/contact', [PageController::class, 'submitContact'])->middleware('throttle:5,1')->name('pages.contact.submit');
Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('pages.privacy');
Route::get('/terms', [PageController::class, 'terms'])->name('pages.terms');
Route::get('/disclaimer', [PageController::class, 'disclaimer'])->name('pages.disclaimer');
Route::get('/cookie-policy', [PageController::class, 'cookies'])->name('pages.cookies');
Route::get('/sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');

// Monetization Click & Affiliate Tracking
Route::post('/ads/{advertisement}/click', [MonetizationController::class, 'trackAdClick'])->name('ads.click');
Route::get('/go/affiliate/{affiliate}', [MonetizationController::class, 'redirectAffiliate'])->name('affiliates.go');

// Optional Free Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/email/verify', [AuthController::class, 'showVerifyNotice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerificationEmail'])->middleware('throttle:6,1')->name('verification.send');
});

// Free Registered User Dashboard
Route::prefix('dashboard')->middleware(['auth', 'active'])->group(function () {
    Route::get('/', [UserDashboardController::class, 'index'])->name('dashboard');
    Route::get('/favorites', [UserDashboardController::class, 'favorites'])->name('dashboard.favorites');
    Route::delete('/favorites/{tool}', [UserDashboardController::class, 'removeFavorite'])->name('dashboard.favorites.remove');
    Route::get('/saved', [UserDashboardController::class, 'saved'])->name('dashboard.saved');
    Route::delete('/saved/{calculation}', [UserDashboardController::class, 'deleteSaved'])->name('dashboard.saved.delete');
    Route::get('/history', [UserDashboardController::class, 'history'])->name('dashboard.history');
    Route::get('/exports', [UserDashboardController::class, 'exports'])->name('dashboard.exports');
    Route::get('/usage', [UserDashboardController::class, 'usage'])->name('dashboard.usage');

    Route::get('/profile', [UserAccountController::class, 'profile'])->name('dashboard.profile');
    Route::post('/profile', [UserAccountController::class, 'updateProfile'])->name('dashboard.profile.update');

    Route::get('/api-keys', [UserAccountController::class, 'apiKeys'])->name('dashboard.api-keys');
    Route::post('/api-keys', [UserAccountController::class, 'storeApiKey'])->name('dashboard.api-keys.store');
    Route::delete('/api-keys/{apiKey}', [UserAccountController::class, 'revokeApiKey'])->name('dashboard.api-keys.revoke');

    Route::get('/notifications', [UserAccountController::class, 'notifications'])->name('dashboard.notifications');
    Route::post('/notifications/{id}/read', [UserAccountController::class, 'markNotificationRead'])->name('dashboard.notifications.read');
    Route::post('/notifications/read-all', [UserAccountController::class, 'markAllNotificationsRead'])->name('dashboard.notifications.read-all');

    Route::get('/security', [UserAccountController::class, 'security'])->name('dashboard.security');
    Route::post('/security/password', [UserAccountController::class, 'updatePassword'])->name('dashboard.security.password');

    Route::get('/privacy', [UserAccountController::class, 'privacy'])->name('dashboard.privacy');
    Route::post('/privacy/preferences', [UserAccountController::class, 'updatePreferences'])->name('dashboard.privacy.preferences');
    Route::delete('/privacy/purge-data', [UserAccountController::class, 'purgeSavedData'])->name('dashboard.privacy.purge-data');
    Route::delete('/privacy/delete-account', [UserAccountController::class, 'deleteAccount'])->name('dashboard.privacy.delete-account');
});

// Admin Dashboard (RBAC Protected)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active', 'admin'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/categories', [AdminDashboardController::class, 'categories'])->name('categories.index');
    Route::get('/tools', [AdminDashboardController::class, 'tools'])->name('tools.index');
    Route::get('/users', [AdminDashboardController::class, 'users'])->name('users.index');
    Route::post('/users/{user}/toggle-status', [AdminDashboardController::class, 'toggleUserStatus'])->name('users.toggle-status');
    Route::get('/settings', [AdminDashboardController::class, 'settings'])->name('settings.index');
    Route::post('/settings', [AdminDashboardController::class, 'updateSettings'])->name('settings.update');
    Route::get('/fair-use', [AdminDashboardController::class, 'fairUse'])->name('fair-use.index');
    Route::post('/fair-use/{log}/reset', [AdminDashboardController::class, 'resetFairUseLog'])->name('fair-use.reset');
    Route::redirect('/fair-use/prune', '/admin/fair-use');
    Route::post('/fair-use/prune', [AdminDashboardController::class, 'pruneFairUse'])->name('fair-use.prune');
    Route::get('/ads', [AdminDashboardController::class, 'ads'])->name('ads.index');
    Route::get('/affiliates', [AdminDashboardController::class, 'affiliates'])->name('affiliates.index');
    Route::get('/blog', [AdminDashboardController::class, 'blog'])->name('blog.index');
    Route::get('/seo', [AdminDashboardController::class, 'seo'])->name('seo.index');
    Route::get('/pricing', [AdminDashboardController::class, 'pricing'])->name('pricing.index');
    Route::post('/pricing/{pricing}/verify', [AdminDashboardController::class, 'verifyPricing'])->name('pricing.verify');
    Route::get('/system', [AdminDashboardController::class, 'system'])->name('system.index');
    Route::post('/system/clear-cache', [AdminDashboardController::class, 'clearCaches'])->name('system.clear-cache');
    Route::get('/audit-logs', [AdminDashboardController::class, 'auditLogs'])->name('audit-logs.index');
});
