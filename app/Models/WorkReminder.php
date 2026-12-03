<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkReminder extends Model
{
    protected $fillable = ['client_id', 'work_project_id', 'work_task_id', 'title', 'description', 'remind_at', 'completed_at', 'notified_at', 'created_by'];
    protected $casts = ['remind_at' => 'datetime', 'completed_at' => 'datetime', 'notified_at' => 'datetime'];

    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function project(): BelongsTo { return $this->belongsTo(WorkProject::class, 'work_project_id'); }
    public function task(): BelongsTo { return $this->belongsTo(WorkTask::class, 'work_task_id'); }
}
