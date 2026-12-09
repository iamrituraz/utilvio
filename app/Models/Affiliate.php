<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Affiliate extends Model
{
    protected $fillable = [
        'company_name',
        'website',
        'logo',
        'affiliate_url',
        'commission_type',
        'commission_value',
        'verified_revenue',
        'verified_conversions',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'commission_value' => 'decimal:2',
            'verified_revenue' => 'decimal:2',
            'verified_conversions' => 'integer',
        ];
    }

    public function tools(): BelongsToMany
    {
        return $this->belongsToMany(Tool::class, 'tool_affiliates')
            ->withPivot(['placement', 'label', 'is_sponsored', 'is_approved', 'start_date', 'end_date', 'status'])
            ->withTimestamps();
    }

    public function toolAssignments(): HasMany
    {
        return $this->hasMany(ToolAffiliate::class);
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(AffiliateClick::class);
    }
}
