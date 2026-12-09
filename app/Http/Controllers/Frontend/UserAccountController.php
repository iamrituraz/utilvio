<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\User;
use App\Models\UserConsent;
use App\Models\UserPreference;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserAccountController extends Controller
{
    public function profile(Request $request): View
    {
        return view('dashboard.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request, AnalyticsService $analytics): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $avatarPath = $user->avatar;
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $ext = strtolower($file->extension() ?: 'png');
            $filename = Str::uuid().'.'.$ext;
            $dir = public_path('uploads/avatars');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $file->move($dir, $filename);
            $avatarPath = 'uploads/avatars/'.$filename;
        }

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'avatar' => $avatarPath,
        ]);

        $analytics->recordAudit($user->id, 'user.profile_updated', User::class, $user->id, $request);

        return back()->with('status', 'Profile updated successfully.');
    }

    public function apiKeys(Request $request): View
    {
        $keys = $request->user()->apiKeys()->latest()->get();

        return view('dashboard.api-keys', compact('keys'));
    }

    public function storeApiKey(Request $request, AnalyticsService $analytics): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'scopes' => ['nullable', 'array'],
            'scopes.*' => ['string', 'in:tools:read,tools:execute,history:read'],
        ]);

        $user = $request->user();
        if ($user->apiKeys()->where('status', 'active')->count() >= 5) {
            return back()->with('error', 'Maximum 5 active personal API keys allowed.');
        }

        $plainKey = 'tf_live_'.bin2hex(random_bytes(20));
        $prefix = substr($plainKey, 0, 14);

        $apiKey = ApiKey::query()->create([
            'user_id' => $user->id,
            'name' => $validated['name'],
            'key_hash' => hash('sha256', $plainKey),
            'key_prefix' => $prefix,
            'scopes' => $validated['scopes'] ?? ['tools:read', 'tools:execute'],
            'rate_limit_per_minute' => 60,
            'status' => 'active',
        ]);

        $analytics->recordAudit($user->id, 'api_key.created', ApiKey::class, $apiKey->id, $request);

        return back()
            ->with('status', 'API key created. Copy it now — it will not be shown again.')
            ->with('new_api_key', $plainKey);
    }

    public function revokeApiKey(ApiKey $apiKey, Request $request, AnalyticsService $analytics): RedirectResponse
    {
        Gate::authorize('delete', $apiKey);

        $id = $apiKey->id;
        $apiKey->delete();
        $analytics->recordAudit($request->user()->id, 'api_key.revoked', ApiKey::class, $id, $request);

        return back()->with('status', 'API key revoked and removed.');
    }

    public function notifications(Request $request): View
    {
        $notifications = $request->user()->notifications()->latest()->paginate(20);

        return view('dashboard.notifications', compact('notifications'));
    }

    public function markNotificationRead(string $id, Request $request): RedirectResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        return back()->with('status', 'Notification marked as read.');
    }

    public function markAllNotificationsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'All notifications marked as read.');
    }

    public function security(Request $request): View
    {
        $recentSecurityLogs = $request->user()
            ->auditLogs()
            ->latest('created_at')
            ->limit(10)
            ->get();

        return view('dashboard.security', compact('recentSecurityLogs'));
    }

    public function updatePassword(Request $request, AnalyticsService $analytics): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = $request->user();
        $user->update(['password' => Hash::make($validated['password'])]);
        $request->session()->regenerate();

        $analytics->recordAudit($user->id, 'user.password_changed', User::class, $user->id, $request);

        return back()->with('status', 'Password updated successfully.');
    }

    public function privacy(Request $request): View
    {
        $user = $request->user();
        $preference = $user->preference ?? new UserPreference([
            'theme' => 'light',
            'currency' => 'USD',
            'timezone' => 'UTC',
            'language' => 'en',
        ]);
        $consent = UserConsent::query()->where('user_id', $user->id)->latest('consented_at')->first();

        return view('dashboard.privacy', compact('preference', 'consent'));
    }

    public function updatePreferences(Request $request, AnalyticsService $analytics): RedirectResponse
    {
        $validated = $request->validate([
            'theme' => ['required', 'in:light,dark'],
            'currency' => ['required', 'in:USD,INR,EUR,GBP,CAD,AUD'],
            'timezone' => ['required', 'timezone'],
            'language' => ['required', 'in:en'],
            'analytics_consent' => ['nullable', 'boolean'],
            'ad_consent' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();

        UserPreference::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'theme' => $validated['theme'],
                'currency' => $validated['currency'],
                'timezone' => $validated['timezone'],
                'language' => $validated['language'],
            ]
        );

        UserConsent::query()->create([
            'user_id' => $user->id,
            'session_id' => $request->session()->getId(),
            'analytics_consent' => (bool) ($validated['analytics_consent'] ?? false),
            'ad_consent' => (bool) ($validated['ad_consent'] ?? false),
            'ip_hash' => hash('sha256', (string) $request->ip()),
            'consented_at' => now(),
        ]);

        $analytics->recordAudit($user->id, 'user.preferences_updated', User::class, $user->id, $request);

        return back()->with('status', 'Preferences & privacy consent saved.');
    }

    public function purgeSavedData(Request $request, AnalyticsService $analytics): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($user) {
            $user->savedCalculations()->delete();
            $user->favoriteTools()->detach();
            $user->toolUsageLogs()->delete();
            $user->toolExportLogs()->delete();
        });

        $analytics->recordAudit($user->id, 'user.data_purged', User::class, $user->id, $request);

        return back()->with('status', 'All saved calculations, favorites, and personal usage logs have been deleted.');
    }

    public function deleteAccount(Request $request, AnalyticsService $analytics): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $userId = $user->id;

        if ($user->hasRole('super-admin')) {
            return back()->with('error', 'Super Admin accounts cannot be self-deleted.');
        }

        $analytics->recordAudit(null, 'user.account_deleted', User::class, $userId, $request);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $user->delete();

        return redirect()->route('home')->with('status', 'Your account and associated personal data have been permanently deleted.');
    }
}
