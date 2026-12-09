<?php

namespace App\Services\UsageLimits;

use App\Models\RateLimitLog;
use App\Models\SiteSetting;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Free-First Fair-Use Engine.
 * Basic calculators and local code utilities remain unlimited.
 * Resource-intensive operations use admin-configurable fair-use thresholds
 * with zero paywalls or paid upgrades.
 */
class FairUseService
{
    private const REASONS = [
        'pdf_daily' => 'PDF rendering consumes server CPU and memory. Daily limits keep the service fast and free for everyone.',
        'mock_rows' => 'Large synthetic dataset generation is capped per run to keep response times fast for all users.',
        'url_scan' => 'External URL inspection triggers outbound network requests and is rate-limited to prevent abuse.',
        'ai_gen_daily' => 'Live AI generation invokes external model APIs and uses a shared free daily allowance.',
    ];

    public function checkAllowance(Tool $tool, ?User $user, string $identifier): array
    {
        if (SiteSetting::getValue('fair_use_enabled', '1') !== '1') {
            return [
                'allowed' => true,
                'unlimited' => true,
                'limit_key' => null,
                'mode' => 'unlimited',
                'used' => 0,
                'limit' => null,
                'remaining' => null,
                'reset_at' => null,
                'reset_human' => null,
                'reason' => null,
                'free_hint' => null,
            ];
        }

        $config = $tool->calculation_config ?? [];
        $limitKey = $config['fair_use_key'] ?? null;

        if (! $limitKey) {
            return [
                'allowed' => true,
                'unlimited' => true,
                'limit_key' => null,
                'mode' => 'unlimited',
                'used' => 0,
                'limit' => null,
                'remaining' => null,
                'reset_at' => null,
                'reset_human' => null,
                'reason' => null,
                'free_hint' => null,
            ];
        }

        $suffix = $user ? '_user' : '_guest';
        $default = match ($limitKey) {
            'mock_rows' => $user ? 2000 : 500,
            'url_scan' => $user ? 10 : 3,
            'ai_gen_daily' => $user ? 20 : 5,
            default => $user ? 15 : 5,
        };
        $limit = max(1, (int) SiteSetting::getValue($limitKey.$suffix, $default));

        if ($limitKey === 'mock_rows') {
            return [
                'allowed' => true,
                'unlimited' => false,
                'limit_key' => $limitKey,
                'mode' => 'per_run',
                'used' => 0,
                'limit' => $limit,
                'remaining' => $limit,
                'reset_at' => null,
                'reset_human' => 'Per execution',
                'reason' => self::REASONS[$limitKey],
                'free_hint' => $user ? null : 'Register a free account to increase per-run row allowance up to '.SiteSetting::getValue('mock_rows_user', 2000).' rows.',
            ];
        }

        $used = $this->currentUsage($limitKey, $identifier);
        $resetAt = now()->endOfDay();

        return [
            'allowed' => $used < $limit,
            'unlimited' => false,
            'limit_key' => $limitKey,
            'mode' => 'daily',
            'used' => $used,
            'limit' => $limit,
            'remaining' => max(0, $limit - $used),
            'reset_at' => $resetAt->toIso8601String(),
            'reset_human' => $resetAt->diffForHumans(),
            'reason' => self::REASONS[$limitKey] ?? 'Fair-use quota protects shared server capacity so all tools stay free.',
            'free_hint' => $user ? null : 'Optional free registration unlocks higher daily fair-use limits at zero cost.',
        ];
    }

    public function consume(Tool $tool, string $identifier, ?User $user = null, ?string $sessionId = null, ?string $ip = null): void
    {
        if (SiteSetting::getValue('fair_use_enabled', '1') !== '1') {
            return;
        }

        $config = $tool->calculation_config ?? [];
        $limitKey = $config['fair_use_key'] ?? null;

        if (! $limitKey || $limitKey === 'mock_rows') {
            return;
        }

        $cacheKey = $this->cacheKey($limitKey, $identifier);
        $resetAt = now()->endOfDay();

        $log = RateLimitLog::query()
            ->where('limit_key', $this->fullLimitKey($limitKey, $identifier))
            ->where('window_reset_at', '>', now())
            ->first();

        if ($log) {
            $log->increment('attempts');
            $attempts = $log->attempts;
        } else {
            RateLimitLog::query()->create([
                'user_id' => $user?->id,
                'session_id' => $sessionId ? substr($sessionId, 0, 100) : null,
                'ip_hash' => $ip ? hash('sha256', $ip) : null,
                'tool_id' => $tool->id,
                'limit_key' => $this->fullLimitKey($limitKey, $identifier),
                'attempts' => 1,
                'window_reset_at' => $resetAt,
                'created_at' => now(),
            ]);
            $attempts = 1;
        }

        Cache::put($cacheKey, $attempts, $resetAt);
    }

    public function currentUsage(string $limitKey, string $identifier): int
    {
        $cacheKey = $this->cacheKey($limitKey, $identifier);
        if (Cache::has($cacheKey)) {
            return (int) Cache::get($cacheKey, 0);
        }

        $attempts = (int) RateLimitLog::query()
            ->where('limit_key', $this->fullLimitKey($limitKey, $identifier))
            ->where('window_reset_at', '>', now())
            ->sum('attempts');

        if ($attempts > 0) {
            Cache::put($cacheKey, $attempts, now()->endOfDay());
        }

        return $attempts;
    }

    public function resetLog(RateLimitLog $log): void
    {
        // limit_key format: "{key}:{identifier}"
        $parts = explode(':', $log->limit_key, 2);
        if (count($parts) === 2) {
            Cache::forget($this->cacheKey($parts[0], $parts[1]));
        }

        $log->delete();
    }

    public function pruneExpiredLogs(): int
    {
        return RateLimitLog::query()
            ->whereNotNull('window_reset_at')
            ->where('window_reset_at', '<=', now())
            ->delete();
    }

    private function fullLimitKey(string $limitKey, string $identifier): string
    {
        return substr("{$limitKey}:{$identifier}", 0, 100);
    }

    private function cacheKey(string $limitKey, string $identifier): string
    {
        return sprintf('fair_use:%s:%s:%s', $limitKey, $identifier, now()->toDateString());
    }
}
