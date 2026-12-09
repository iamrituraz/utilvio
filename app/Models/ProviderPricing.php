<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderPricing extends Model
{
    protected $table = 'provider_pricing';

    protected $fillable = [
        'pricing_source_id',
        'provider',
        'service_type',
        'model_or_tier',
        'unit',
        'input_cost_per_unit',
        'output_cost_per_unit',
        'currency',
        'effective_date',
        'verified_at',
        'metadata',
        'is_current',
    ];

    protected function casts(): array
    {
        return [
            'input_cost_per_unit' => 'decimal:6',
            'output_cost_per_unit' => 'decimal:6',
            'effective_date' => 'date',
            'verified_at' => 'datetime',
            'metadata' => 'array',
            'is_current' => 'boolean',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(PricingSource::class, 'pricing_source_id');
    }
}
