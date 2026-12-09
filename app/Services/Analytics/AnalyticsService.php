<?php

namespace App\Services\Analytics;

use App\Models\AuditLog;
use App\Models\Tool;
use App\Models\ToolExportLog;
use App\Models\ToolUsageCounter;
use App\Models\ToolUsageLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function recordToolView(Tool $tool): void
    {
        $this->incrementDailyCounter($tool, 'total_views');
    }

    public function recordToolExecution(Tool $tool, ?int $userId, ?string $sessionId, int $executionTimeMs, string $status = 'success'): void
    {
        DB::transaction(function () use ($tool, $userId, $sessionId, $executionTimeMs, $status) {
            ToolUsageLog::query()->create([
                'user_id' => $userId,
                'session_id' => $sessionId ? substr($sessionId, 0, 100) : null,
                'tool_id' => $tool->id,
                'execution_time_ms' => max(0, $executionTimeMs),
                'status' => $status,
                'created_at' => now(),
            ]);

            if ($status === 'success') {
                $this->incrementDailyCounter($tool, 'total_executions');
            }
        });
    }

    public function recordToolExport(Tool $tool, ?int $userId, ?string $sessionId, string $format): void
    {
        DB::transaction(function () use ($tool, $userId, $sessionId, $format) {
            ToolExportLog::query()->create([
                'user_id' => $userId,
                'session_id' => $sessionId ? substr($sessionId, 0, 100) : null,
                'tool_id' => $tool->id,
                'format' => strtolower($format),
                'created_at' => now(),
            ]);

            $this->incrementDailyCounter($tool, 'total_exports');
        });
    }

    public function recordAudit(?int $userId, string $action, ?string $entityType = null, ?int $entityId = null, ?Request $request = null, array $metadata = []): void
    {
        AuditLog::query()->create([
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'ip_address' => $request?->ip(),
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }

    private function incrementDailyCounter(Tool $tool, string $column): void
    {
        $today = now()->toDateString();

        $counter = ToolUsageCounter::query()
            ->where('tool_id', $tool->id)
            ->whereDate('usage_date', $today)
            ->first();

        if (! $counter) {
            $counter = ToolUsageCounter::query()->create([
                'tool_id' => $tool->id,
                'usage_date' => $today,
                'total_views' => 0,
                'total_executions' => 0,
                'total_exports' => 0,
                'unique_sessions' => 0,
            ]);
        }

        $counter->increment($column);
    }
}
