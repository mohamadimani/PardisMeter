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

    public function propertyTypeLabel(): string
    {
        return [
            'residential' => 'مسکونی',
            'commercial' => 'تجاری',
            'office' => 'اداری',
            'mixed' => 'مختلط',
        ][$this->property_type] ?? $this->property_type;
    }

    public function statusLabel(): string
    {
        return [
            'planning' => 'در مرحله برنامه‌ریزی',
            'under_construction' => 'در حال ساخت',
            'completed' => 'تکمیل‌شده',
            'paused' => 'متوقف‌شده',
        ][$this->status] ?? $this->status;
    }
}
