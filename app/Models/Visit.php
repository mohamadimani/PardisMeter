<?php

namespace App\Models;

use App\Support\Analytics\GeoIp;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Visit extends Model
{
    /** Only created_at is kept; a page view is never updated after the beacon. */
    public const UPDATED_AT = null;

    protected $fillable = [
        'ip_address', 'visitor_key', 'session_key', 'user_id',
        'method', 'path', 'query', 'locale', 'status', 'duration_ms',
        'referer', 'referer_host', 'referer_type', 'search_engine',
        'utm_source', 'utm_medium', 'utm_campaign',
        'user_agent', 'device_type', 'browser', 'browser_version', 'platform',
        'country', 'is_bot', 'bot_name', 'is_human_verified',
        'time_on_page', 'screen_width', 'created_at',
    ];

    protected $casts = [
        'is_bot' => 'boolean',
        'is_human_verified' => 'boolean',
        'status' => 'integer',
        'duration_ms' => 'integer',
        'time_on_page' => 'integer',
        'screen_width' => 'integer',
        'created_at' => 'datetime',
    ];

    public const DEVICE_LABELS = [
        'desktop' => 'دسکتاپ',
        'mobile' => 'موبایل',
        'tablet' => 'تبلت',
        'bot' => 'ربات',
    ];

    public const SOURCE_LABELS = [
        'direct' => 'مستقیم',
        'search' => 'موتور جستجو',
        'social' => 'شبکه اجتماعی',
        'referral' => 'ارجاع از سایت دیگر',
        'marketplace' => 'سایت‌های فروش و آگهی',
        'campaign' => 'کمپین',
        'internal' => 'داخلی',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Traffic from something that announced itself as a crawler. */
    public function scopeBots(Builder $query): Builder
    {
        return $query->where('is_bot', true);
    }

    /**
     * Everything not flagged as a crawler.
     *
     * Not the same as scopeHumans(): this still includes anything that forged a
     * browser user agent. It is the honest upper bound on human traffic.
     */
    public function scopeNotBots(Builder $query): Builder
    {
        return $query->where('is_bot', false);
    }

    /** Confirmed by the beacon — a real browser ran JavaScript on the page. */
    public function scopeHumans(Builder $query): Builder
    {
        return $query->where('is_human_verified', true);
    }

    /** First view of a page in this site, rather than a click within it. */
    public function scopeEntries(Builder $query): Builder
    {
        return $query->whereNot('referer_type', 'internal');
    }

    /** Named betweenRange, not between: Builder already has a between() method. */
    public function scopeBetweenRange(Builder $query, $from, $to): Builder
    {
        return $query->whereBetween('created_at', [$from, $to]);
    }

    public function countryName(): string
    {
        return GeoIp::name($this->country);
    }

    public function countryFlag(): string
    {
        return GeoIp::flag($this->country);
    }

    public function deviceLabel(): string
    {
        return self::DEVICE_LABELS[$this->device_type] ?? ($this->device_type ?: '—');
    }

    public function sourceLabel(): string
    {
        return self::SOURCE_LABELS[$this->referer_type] ?? ($this->referer_type ?: '—');
    }

    /** "Chrome 131" — or just the browser when the version was unreadable. */
    public function browserLabel(): string
    {
        if (blank($this->browser)) {
            return $this->bot_name ? 'ربات: ' . $this->bot_name : '—';
        }

        return trim($this->browser . ' ' . ($this->browser_version ?? ''));
    }

    public function fullPath(): string
    {
        return $this->path . (filled($this->query) ? '?' . $this->query : '');
    }
}
