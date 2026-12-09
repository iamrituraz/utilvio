<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ToolUsageCounter extends Model
{
    protected $fillable = [
        'tool_id',
        'usage_date',
        'total_views',
        'total_executions',
        'total_exports',
        'unique_sessions',
    ];

    protected function casts(): array
    {
        return [
            'total_views' => 'integer',
            'total_executions' => 'integer',
            'total_exports' => 'integer',
            'unique_sessions' => 'integer',
        ];
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class);
    }
}
