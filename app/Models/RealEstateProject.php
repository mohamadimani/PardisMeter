<?php

namespace App\Models;

use App\Support\Concerns\HasTranslatableSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class RealEstateProject extends Model
{
    use HasTranslations;
    use HasTranslatableSlug;

    protected string $slugSource = 'title';

    public $translatable = [
        'title',
        'slug',
        'short_description',
        'description',
        'address',
        'meta_title',
        'meta_description',
    ];

    protected $fillable = [
        'title', 'slug', 'short_description', 'description', 'address',
        'property_type', 'status', 'province', 'city', 'neighborhood',
        'builder_name', 'video_url', 'duration_months',
        'land_area', 'built_area', 'floors_count', 'construction_progress',
        'investable_area', 'base_price_per_meter', 'similar_area_price_per_meter',
        'min_investment_amount', 'floor_coefficients', 'investment_status',
        'start_date', 'estimated_completion_date', 'latitude', 'longitude',
        'location_url', 'amenities', 'cover_image', 'gallery',
        'is_published', 'is_featured', 'sort_order', 'meta_title',
        'meta_description', 'og_image', 'is_indexable',
    ];

    protected $casts = [
        'land_area' => 'decimal:2',
        'built_area' => 'decimal:2',
        'investable_area' => 'decimal:2',
        'base_price_per_meter' => 'integer',
        'similar_area_price_per_meter' => 'integer',
        'min_investment_amount' => 'integer',
        'duration_months' => 'integer',
        'floor_coefficients' => 'array',
        'floors_count' => 'integer',
        'construction_progress' => 'integer',
        'start_date' => 'date',
        'estimated_completion_date' => 'date',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'amenities' => 'array',
        'gallery' => 'array',
        'is_published' => 'boolean',
        'is_featured' => 'boolean',
        'is_indexable' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function units(): HasMany
    {
        return $this->hasMany(PropertyUnit::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function getUrl(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return route('projects.show', [
            'locale' => $locale,
            'slug' => $this->routeSlug($locale),
        ]);
    }

    /** Multiplier for a floor; floors without an entry use 1.0. */
    public function floorCoefficient(?int $floor): float
    {
        if ($floor === null) {
            return 1.0;
        }

        $value = ($this->floor_coefficients ?? [])[(string) $floor] ?? null;

        return is_numeric($value) && $value > 0 ? (float) $value : 1.0;
    }

    /** Price per square metre (Toman) for a floor, or null if no base price is set. */
    public function pricePerMeterForFloor(?int $floor): ?int
    {
        if (! $this->base_price_per_meter) {
            return null;
        }

        return (int) round($this->base_price_per_meter * $this->floorCoefficient($floor));
    }

    /** Total price (Toman) for an area on a floor. Server-side source of truth. */
    public function priceForArea(float $area, ?int $floor): ?int
    {
        $perMeter = $this->pricePerMeterForFloor($floor);

        return $perMeter === null ? null : (int) round($perMeter * $area);
    }

    public function isInvestmentOpen(): bool
    {
        return $this->investment_status === 'open' && (bool) $this->base_price_per_meter;
    }

    public function investmentStatusLabel(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        $labels = [
            'coming_soon' => ['fa' => 'به‌زودی آغاز می‌شود', 'en' => 'Coming soon', 'ar' => 'يبدأ قريباً'],
            'open' => ['fa' => 'در حال جذب سرمایه', 'en' => 'Accepting investments', 'ar' => 'جارٍ استقبال الاستثمارات'],
            'closed' => ['fa' => 'تکمیل ظرفیت سرمایه‌گذاری', 'en' => 'Investment fully subscribed', 'ar' => 'اكتمل التمويل الاستثماري'],
        ];

        return $labels[$this->investment_status][$locale] ?? $labels['closed'][$locale] ?? $labels['closed']['fa'];
    }

    public function propertyTypeLabel(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        $labels = [
            'residential' => ['fa' => 'مسکونی', 'en' => 'Residential', 'ar' => 'سكني'],
            'commercial' => ['fa' => 'تجاری', 'en' => 'Commercial', 'ar' => 'تجاري'],
            'office' => ['fa' => 'اداری', 'en' => 'Office', 'ar' => 'مكتبي'],
            'mixed' => ['fa' => 'مختلط', 'en' => 'Mixed use', 'ar' => 'متعدد الاستخدامات'],
        ];

        return $labels[$this->property_type][$locale] ?? $labels[$this->property_type]['fa'] ?? (string) $this->property_type;
    }

    public function statusLabel(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        $labels = [
            'planning' => ['fa' => 'در مرحله برنامه‌ریزی', 'en' => 'In planning', 'ar' => 'قيد التخطيط'],
            'under_construction' => ['fa' => 'در حال ساخت', 'en' => 'Under construction', 'ar' => 'قيد الإنشاء'],
            'completed' => ['fa' => 'تکمیل‌شده', 'en' => 'Completed', 'ar' => 'مكتمل'],
            'paused' => ['fa' => 'متوقف‌شده', 'en' => 'On hold', 'ar' => 'متوقف'],
        ];

        return $labels[$this->status][$locale] ?? $labels[$this->status]['fa'] ?? (string) $this->status;
    }
}
