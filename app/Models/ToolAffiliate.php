<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ToolAffiliate extends Model
{
    protected $fillable = [
        'tool_id',
        'affiliate_id',
        'placement',
        'label',
        'is_sponsored',
        'is_approved',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'is_sponsored' => 'boolean',
            'is_approved' => 'boolean',
            'start_date' => 'datetime',
            'end_date' => 'datetime',
        ];
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class);
    }

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }
}
