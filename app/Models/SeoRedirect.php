<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoRedirect extends Model
{
    protected $fillable = [
        'source_path',
        'destination_path',
        'redirect_type',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'redirect_type' => 'integer',
        ];
    }
}
