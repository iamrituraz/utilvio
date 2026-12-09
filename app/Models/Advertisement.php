<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Advertisement extends Model
{
    protected $fillable = [
        'title',
        'placement',
        'ad_code',
        'start_date',
        'end_date',
        'device_target',
        'impressions',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'impressions' => 'integer',
        ];
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(AdClick::class);
    }
}
