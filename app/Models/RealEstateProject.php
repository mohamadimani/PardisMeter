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
        'land_area', 'built_area', 'floors_count', 'construction_progress',
        'start_date', 'estimated_completion_date', 'latitude', 'longitude',
        'location_url', 'amenities', 'cover_image', 'gallery',
        'is_published', 'is_featured', 'sort_order', 'meta_title',
        'meta_description', 'og_image', 'is_indexable',
    ];

    protected $casts = [
        'land_area' => 'decimal:2',
        'built_area' => 'decimal:2',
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
