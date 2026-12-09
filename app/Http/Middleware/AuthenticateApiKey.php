<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next, string $mode = 'required'): Response
    {
        $token = $request->bearerToken() ?: $request->header('X-API-Key');

        if ($token) {
            $hash = hash('sha256', $token);
            $apiKey = ApiKey::query()
                ->with('user')
                ->where('key_hash', $hash)
                ->where('status', 'active')
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->first();

            if (! $apiKey || ! $apiKey->user || ! $apiKey->user->isActive()) {
                return response()->json([
                    'success' => false,
                    'error' => 'invalid_api_key',
                    'message' => 'The provided API key is invalid, expired, or belongs to a suspended account.',
                ], 401);
            }

            $apiKey->forceFill(['last_used_at' => now()])->save();
            $request->attributes->set('api_key', $apiKey);
            Auth::setUser($apiKey->user);
        } elseif ($mode === 'required' && ! Auth::check()) {
            return response()->json([
                'success' => false,
                'error' => 'authentication_required',
                'message' => 'A valid personal API key (Bearer or X-API-Key) is required for this endpoint.',
            ], 401);
        }

        return $next($request);
    }
}
