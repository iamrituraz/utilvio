<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use App\Models\UserPreference;
use App\Services\Analytics\AnalyticsService;
use App\Services\SEO\SeoService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(SeoService $seo): View
    {
        return view('auth.login', [
            'seoMeta' => $seo->buildMeta([
                'title' => 'Sign In',
                'robots' => 'noindex,follow',
            ]),
        ]);
    }

    public function login(LoginRequest $request, AnalyticsService $analytics): RedirectResponse
    {
        $throttleKey = Str::lower($request->string('email')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Too many login attempts. Please wait {$seconds} seconds.",
            ])->onlyInput('email');
        }

        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->onlyInput('email');
        }

        /** @var User $user */
        $user = Auth::user();
        if (! $user->isActive()) {
            Auth::logout();

            return back()->withErrors([
                'email' => 'Your account has been suspended.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $analytics->recordAudit($user->id, 'auth.login', User::class, $user->id, $request);

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        $intended = (string) $request->session()->get('url.intended', '');
        if ($intended !== '' && str_contains(parse_url($intended, PHP_URL_PATH) ?? '', '/admin')) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister(SeoService $seo): View
    {
        return view('auth.register', [
            'seoMeta' => $seo->buildMeta([
                'title' => 'Create Free Account',
                'robots' => 'noindex,follow',
            ]),
        ]);
    }

    public function register(RegisterRequest $request, AnalyticsService $analytics): RedirectResponse
    {
        $user = User::query()->create([
            'name' => $request->string('name'),
            'email' => $request->string('email'),
            'password' => Hash::make($request->string('password')),
            'status' => 'active',
        ]);

        $userRole = Role::query()->where('slug', 'user')->first();
        if ($userRole) {
            $user->roles()->attach($userRole->id);
        }

        UserPreference::query()->create([
            'user_id' => $user->id,
            'theme' => 'light',
            'currency' => 'USD',
            'timezone' => 'UTC',
            'language' => 'en',
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        event(new Registered($user));
        $analytics->recordAudit($user->id, 'auth.registered', User::class, $user->id, $request);

        return redirect()->route('dashboard')->with('status', 'Welcome! Your free account is ready.');
    }

    public function showForgotPassword(SeoService $seo): View
    {
        return view('auth.forgot-password', [
            'seoMeta' => $seo->buildMeta([
                'title' => 'Forgot Password',
                'robots' => 'noindex,nofollow',
            ]),
        ]);
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:160']]);

        $status = PasswordBroker::sendResetLink($request->only('email'));

        return $status === PasswordBroker::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    public function showResetPassword(Request $request, string $token, SeoService $seo): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
            'seoMeta' => $seo->buildMeta([
                'title' => 'Set New Password',
                'robots' => 'noindex,nofollow',
            ]),
        ]);
    }

    public function resetPassword(Request $request, AnalyticsService $analytics): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:160'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $status = PasswordBroker::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use ($request, $analytics) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
                $analytics->recordAudit($user->id, 'auth.password_reset', User::class, $user->id, $request);
            }
        );

        return $status === PasswordBroker::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }

    public function showVerifyNotice(Request $request, SeoService $seo): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        return view('auth.verify-email', [
            'seoMeta' => $seo->buildMeta([
                'title' => 'Verify Email Address',
                'robots' => 'noindex,nofollow',
            ]),
        ]);
    }

    public function verifyEmail(EmailVerificationRequest $request, AnalyticsService $analytics): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->fulfill();
            $analytics->recordAudit($request->user()->id, 'auth.email_verified', User::class, $request->user()->id, $request);
        }

        return redirect()->route('dashboard')->with('status', 'Email address verified successfully.');
    }

    public function resendVerificationEmail(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'Verification link sent to your email address.');
    }

    public function logout(Request $request, AnalyticsService $analytics): RedirectResponse
    {
        $userId = Auth::id();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($userId) {
            $analytics->recordAudit($userId, 'auth.logout', User::class, $userId, $request);
        }

        return redirect()->route('home');
    }
}
