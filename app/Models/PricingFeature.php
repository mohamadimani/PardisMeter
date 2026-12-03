<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Translatable\HasTranslations;

class PricingFeature extends Model
{
    use HasTranslations;

    public $translatable = ['title', 'description'];

    protected $fillable = [
        'pricing_feature_group_id', 'title', 'description', 'icon',
        'price', 'price_type', 'is_included', 'is_default_checked', 'package_tier',
        'is_global', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'price' => 'integer',
        'is_included' => 'boolean',
        'is_default_checked' => 'boolean',
        'package_tier' => 'integer',
        'is_global' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * The pricing page's three packages (شروع، استاندارد، حرفه‌ای). A module
     * joins the package it names and every larger one; null keeps it out of
     * all three. Modules in the base price (is_included) are in every package.
     */
    public const PACKAGE_TIERS = [
        1 => 'از پکیج شروع (هر سه پکیج)',
        2 => 'از پکیج استاندارد (استاندارد و حرفه‌ای)',
        3 => 'فقط پکیج حرفه‌ای',
    ];

    /** Canonical keys → Persian labels (the admin UI is Persian). */
    public const PRICE_TYPES = [
        'fixed' => 'قیمت ثابت',
        'from' => 'شروع از (قیمت پایه‌ی متغیر)',
        'free' => 'رایگان / شامل پکیج',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(PricingFeatureGroup::class, 'pricing_feature_group_id');
    }

    public function tabs(): BelongsToMany
    {
        return $this->belongsToMany(PricingTab::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeGlobal(Builder $query): Builder
    {
        return $query->where('is_global', true);
    }

    /**
     * Per-request memo of the global modules.
     *
     * Every tab's list includes them, so without this the same query ran once
     * per tab on a page that renders all of them at once. Same approach as
     * MenuItem::lookup().
     */
    protected static ?Collection $globalMemo = null;

    public static function globalCached(): Collection
    {
        return static::$globalMemo ??= static::query()
            ->with('group')
            ->active()
            ->global()
            ->orderBy('sort_order')
            ->get();
    }

    /** What actually gets added to the running total. */
    public function effectivePrice(): int
    {
        if ($this->is_included || $this->price_type === 'free') {
            return 0;
        }

        return $this->price;
    }

    public function displayTitle(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return $this->getTranslation('title', $locale, false)
            ?: $this->getTranslation('title', config('locales.fallback'), false)
            ?: '—';
    }
}
