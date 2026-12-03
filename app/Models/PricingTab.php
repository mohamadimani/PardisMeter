<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class PricingTab extends Model
{
    use HasTranslations;

    public $translatable = ['title', 'tagline', 'description', 'base_note'];

    protected $fillable = [
        'slug', 'title', 'tagline', 'description', 'base_note',
        'icon', 'base_price', 'is_popular', 'is_standalone', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'base_price' => 'integer',
        'is_popular' => 'boolean',
        'is_standalone' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /** Modules attached to this tab specifically. Global ones are not listed here. */
    public function features(): BelongsToMany
    {
        return $this->belongsToMany(PricingFeature::class)->orderBy('sort_order');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(PricingRequest::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Only tabs that actually have a title in this locale.
     *
     * The other content models get this from HasTranslatableSlug by testing the
     * slug column, but a tab's slug is a single technical string shared by every
     * locale, so the title is what says whether the tab was translated.
     */
    public function scopeTranslatedIn(Builder $query, ?string $locale = null): Builder
    {
        $locale = $locale ?: app()->getLocale();

        return $query
            ->whereNotNull("title->{$locale}")
            ->where("title->{$locale}", '!=', '');
    }

    public function displayTitle(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return $this->getTranslation('title', $locale, false)
            ?: $this->getTranslation('title', config('locales.fallback'), false)
            ?: $this->slug;
    }

    /**
     * Every module shown under this tab: the ones attached to it plus every
     * global one, ordered as a single list so the groups read continuously.
     *
     * @return \Illuminate\Support\Collection<int, PricingFeature>
     */
    public function allFeatures(): \Illuminate\Support\Collection
    {
        // A standalone tab (its own product page) takes only its own modules.
        return $this->features
            ->merge($this->is_standalone ? [] : PricingFeature::globalCached())
            ->filter->is_active
            ->unique('id')
            ->sortBy([
                fn (PricingFeature $a, PricingFeature $b) => ($a->group->sort_order ?? PHP_INT_MAX) <=> ($b->group->sort_order ?? PHP_INT_MAX),
                fn (PricingFeature $a, PricingFeature $b) => $a->sort_order <=> $b->sort_order,
            ])
            ->values();
    }
}
