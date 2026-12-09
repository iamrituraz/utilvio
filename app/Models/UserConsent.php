<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserConsent extends Model
{
    protected $table = 'user_consent';

    protected $fillable = [
        'user_id',
        'session_id',
        'analytics_consent',
        'ad_consent',
        'ip_hash',
        'consented_at',
    ];

    protected function casts(): array
    {
        return [
            'analytics_consent' => 'boolean',
            'ad_consent' => 'boolean',
            'consented_at' => 'datetime',
        ];
    }
}
