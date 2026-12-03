<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'value',
        'type',
        'is_translatable',
    ];

    protected $casts = [
        // Stored as JSON so a value can be a scalar, an array, or a
        // per-locale map like {"fa": "...", "en": "..."}.
        'value' => 'array',
        'is_translatable' => 'boolean',
    ];
}
