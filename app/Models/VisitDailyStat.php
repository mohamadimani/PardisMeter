<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VisitDailyStat extends Model
{
    protected $fillable = [
        'date', 'dimension', 'value',
        'views', 'visitors', 'sessions', 'bot_views', 'human_views',
    ];

    protected $casts = [
        'date' => 'date',
        'views' => 'integer',
        'visitors' => 'integer',
        'sessions' => 'integer',
        'bot_views' => 'integer',
        'human_views' => 'integer',
    ];

    /** The dimensions the aggregator writes. 'total' carries one row per day. */
    public const DIMENSIONS = ['total', 'country', 'referer_type', 'device_type', 'browser', 'path', 'locale'];

    public function scopeDimension(Builder $query, string $dimension): Builder
    {
        return $query->where('dimension', $dimension);
    }

    public function scopeBetween(Builder $query, $from, $to): Builder
    {
        return $query->whereBetween('date', [$from, $to]);
    }
}
