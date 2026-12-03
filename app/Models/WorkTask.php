<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkTask extends Model
{
    protected $fillable = ['work_project_id', 'client_id', 'assigned_to', 'title', 'description', 'status', 'priority', 'due_at', 'completed_at', 'created_by'];
    protected $casts = ['due_at' => 'datetime', 'completed_at' => 'datetime'];

    public function project(): BelongsTo { return $this->belongsTo(WorkProject::class, 'work_project_id'); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
}
