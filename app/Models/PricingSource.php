<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PricingSource extends Model
{
    protected $fillable = [
        'name',
        'category',
        'source_url',
        'effective_date',
        'verified_at',
        'notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function providerPricing(): HasMany
    {
        return $this->hasMany(ProviderPricing::class);
    }
}
