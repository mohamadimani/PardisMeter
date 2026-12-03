<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    use \App\Models\Concerns\RecordsSource;

    protected $fillable = [
        'name', 'email', 'phone', 'subject', 'message',
        'locale', 'ip_address', 'user_agent',
        'source', 'source_campaign',
        'is_read', 'read_at', 'replied_at', 'admin_notes',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
        'replied_at' => 'datetime',
    ];

    public function scopeUnread(Builder $query): Builder
    {
        return $query->where('is_read', false);
    }

    public function markAsRead(): void
    {
        if (! $this->is_read) {
            $this->forceFill(['is_read' => true, 'read_at' => now()])->save();
        }
    }
}
