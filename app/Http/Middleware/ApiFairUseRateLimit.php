<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Models\ApiUsageLog;
use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ApiFairUseRateLimit
{
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);
        /** @var ApiKey|null $apiKey */
        $apiKey = $request->attributes->get('api_key');
        $user = $request->user();

        if ($apiKey) {
            $limit = max(1, (int) $apiKey->rate_limit_per_minute);
            $key = 'api:key:'.$apiKey->id;
        } elseif ($user) {
            $limit = max(1, (int) SiteSetting::getValue('api_rpm_user', 60));
            $key = 'api:user:'.$user->id;
        } else {
            $limit = max(1, (int) SiteSetting::getValue('api_rpm_guest', 30));
            $key = 'api:ip:'.hash('sha256', (string) $request->ip());
        }

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            $retryAfter = RateLimiter::availableIn($key);
            $this->logApiCall($request, $apiKey?->id, $user?->id, 429, $startedAt);

            return response()->json([
                'success' => false,
                'error' => 'fair_use_rate_limit',
                'message' => 'API fair-use rate limit exceeded. All endpoints remain free — please retry after cooldown.',
                'limit' => $limit,
                'remaining' => 0,
                'retry_after_seconds' => $retryAfter,
                'reset_at' => now()->addSeconds($retryAfter)->toIso8601String(),
            ], 429, [
                'X-RateLimit-Limit' => (string) $limit,
                'X-RateLimit-Remaining' => '0',
                'Retry-After' => (string) $retryAfter,
            ]);
        }

        RateLimiter::hit($key, 60);
        $remaining = max(0, $limit - RateLimiter::attempts($key));

        $response = $next($request);

        $response->headers->set('X-RateLimit-Limit', (string) $limit);
        $response->headers->set('X-RateLimit-Remaining', (string) $remaining);

        $this->logApiCall($request, $apiKey?->id, $user?->id, $response->getStatusCode(), $startedAt);

        return $response;
    }

    private function logApiCall(Request $request, ?int $apiKeyId, ?int $userId, int $statusCode, float $startedAt): void
    {
        try {
            ApiUsageLog::query()->create([
                'api_key_id' => $apiKeyId,
                'user_id' => $userId,
                'endpoint' => substr('/'.$request->path(), 0, 150),
                'method' => $request->method(),
                'status_code' => $statusCode,
                'execution_time_ms' => max(1, (int) round((microtime(true) - $startedAt) * 1000)),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Do not fail API responses on analytics log write issues
        }
    }
}
