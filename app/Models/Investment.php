<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Investment extends Model
{
    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_PAID = 'paid';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'code', 'investor_id', 'real_estate_project_id', 'property_unit_id',
        'floor', 'area', 'price_per_meter', 'amount', 'input_mode', 'status',
    ];

    protected $casts = [
        'area' => 'decimal:2',
        'price_per_meter' => 'integer',
        'amount' => 'integer',
        'floor' => 'integer',
    ];

    public function investor(): BelongsTo
    {
        return $this->belongsTo(Investor::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(RealEstateProject::class, 'real_estate_project_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(PropertyUnit::class, 'property_unit_id');
    }

    public function statusLabel(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        $labels = [
            self::STATUS_PENDING_PAYMENT => ['fa' => 'در انتظار پرداخت', 'en' => 'Pending payment', 'ar' => 'بانتظار الدفع'],
            self::STATUS_PAID => ['fa' => 'پرداخت‌شده', 'en' => 'Paid', 'ar' => 'مدفوع'],
            self::STATUS_CANCELLED => ['fa' => 'لغوشده', 'en' => 'Cancelled', 'ar' => 'ملغى'],
        ];

        return $labels[$this->status][$locale] ?? $labels[$this->status]['fa'] ?? (string) $this->status;
    }
}
