<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RateLimitLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'session_id',
        'ip_hash',
        'tool_id',
        'limit_key',
        'attempts',
        'window_reset_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'window_reset_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
