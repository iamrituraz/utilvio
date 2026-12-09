<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegionalTariff extends Model
{
    protected $fillable = [
        'country_code',
        'region',
        'tariff_type',
        'rate_name',
        'rate_value',
        'unit',
        'currency',
        'effective_date',
        'source_url',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'rate_value' => 'decimal:4',
            'effective_date' => 'date',
            'metadata' => 'array',
        ];
    }
}
