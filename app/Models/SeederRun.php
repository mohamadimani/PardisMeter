<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeederRun extends Model
{
    protected $fillable = [
        'seeder', 'user_id', 'succeeded', 'output',
    ];

    protected $casts = [
        'succeeded' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
