<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A stored morning report (App\Support\ExecutiveReport\MorningReportService). */
class DailyReport extends Model
{
    protected $fillable = ['report_date', 'data', 'ai_analysis', 'ai_status', 'generated_at', 'generated_by'];
    protected $casts = ['report_date' => 'date', 'data' => 'array', 'generated_at' => 'datetime'];

    public function generator(): BelongsTo { return $this->belongsTo(User::class, 'generated_by'); }
}
