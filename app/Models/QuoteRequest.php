<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class QuoteRequest extends Model
{
    use \App\Models\Concerns\RecordsSource;

    protected $fillable = [
        'name', 'company', 'phone', 'email',
        'product', 'grade', 'quantity', 'unit', 'packaging', 'message',
        'status', 'is_read', 'read_at', 'admin_notes',
        'locale', 'ip_address', 'user_agent',
        'source', 'source_campaign',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    /** Canonical option keys → Persian labels (admin UI is Persian). */
    public const UNITS = [
        'liter' => 'لیتر',
        'kg' => 'کیلوگرم',
        'ton' => 'تن',
        'drum' => 'بشکه',
    ];

    public const PACKAGING = [
        'drum' => 'بشکه',
        'ibc' => 'مخزن IBC',
        'bulk' => 'فله',
    ];

    public const STATUSES = [
        'new' => 'جدید',
        'contacted' => 'تماس گرفته شد',
        'quoted' => 'پیش‌فاکتور صادر شد',
        'closed' => 'بسته‌شده',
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
