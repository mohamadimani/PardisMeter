<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkProject extends Model
{
    protected $fillable = ['client_id', 'title', 'description', 'status', 'progress', 'budget', 'paid_amount', 'start_date', 'due_date', 'completed_at', 'notes', 'created_by'];
    protected $casts = ['start_date' => 'date', 'due_date' => 'date', 'completed_at' => 'date', 'budget' => 'integer', 'paid_amount' => 'integer'];

    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function tasks(): HasMany { return $this->hasMany(WorkTask::class); }
    public function reminders(): HasMany { return $this->hasMany(WorkReminder::class); }
    public function transactions(): HasMany { return $this->hasMany(WorkTransaction::class); }

    /** Paid income recorded for this project (see WorkTransaction::booted). */
    public function receivedTotal(): int
    {
        return (int) $this->transactions()->where('type', 'income')->where('status', 'paid')->sum('amount');
    }

    /** Re-reads paid_amount from the project's transactions. */
    public static function syncPaidAmount(int $projectId): void
    {
        $project = static::query()->find($projectId);
        if ($project) {
            $project->forceFill(['paid_amount' => $project->receivedTotal()])->saveQuietly();
        }
    }
}
