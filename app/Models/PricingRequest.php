<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PricingRequest extends Model
{
    use \App\Models\Concerns\RecordsSource;

    protected $fillable = [
        'pricing_tab_id', 'tab_title',
        'name', 'phone', 'email', 'message', 'custom_features',
        'selected_features', 'base_price', 'total_price',
        'status', 'is_read', 'read_at', 'admin_notes',
        'locale', 'ip_address', 'user_agent',
        'source', 'source_campaign',
    ];

    protected $casts = [
        'selected_features' => 'array',
        'base_price' => 'integer',
        'total_price' => 'integer',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    /** Mirrors QuoteRequest::STATUSES so both inboxes read the same. */
    public const STATUSES = [
        'new' => 'جدید',
        'contacted' => 'تماس گرفته شد',
        'quoted' => 'پیش‌فاکتور صادر شد',
        'closed' => 'بسته‌شده',
    ];

    public function tab(): BelongsTo
    {
        return $this->belongsTo(PricingTab::class, 'pricing_tab_id');
    }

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
