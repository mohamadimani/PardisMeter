<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class FestivalOrder extends Model
{
    public const STATUSES = [
        'pending' => 'در انتظار پرداخت',
        'paid' => 'پرداخت‌شده',
        'failed' => 'ناموفق',
        'request' => 'ثبت بدون پرداخت',
    ];

    protected $fillable = [
        'festival_id', 'code', 'package_key', 'package_title', 'amount', 'name', 'phone',
        'business_name', 'domain', 'notes', 'status', 'authority', 'ref_id', 'card_pan',
        'paid_at', 'client_id', 'ip_address', 'is_reviewed',
    ];

    protected $casts = ['amount' => 'integer', 'paid_at' => 'datetime', 'is_reviewed' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(function (self $order) {
            $order->code ??= self::newCode();
        });
    }

    public function festival(): BelongsTo { return $this->belongsTo(Festival::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }

    /** Short, unguessable tracking code: BW-7K3Q9P. */
    public static function newCode(): string
    {
        do {
            $code = 'BW-' . strtoupper(Str::random(6));
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
