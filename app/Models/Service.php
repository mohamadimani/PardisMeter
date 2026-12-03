<?php

namespace App\Models;

use App\Support\Concerns\HasTranslatableSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Service extends Model
{
    use HasTranslations;
    use HasTranslatableSlug;

    protected string $slugSource = 'title';

    public $translatable = [
        'title', 'slug', 'short_description', 'description', 'image_alt',
        'meta_title', 'meta_description',
    ];

    protected $fillable = [
        'title', 'slug', 'short_description', 'description',
        'icon', 'image', 'image_alt',
        'is_active', 'is_featured', 'sort_order',
        'meta_title', 'meta_description', 'og_image', 'is_indexable',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'is_indexable' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function getUrl(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return route('services.show', [
            'locale' => $locale,
            'slug' => $this->routeSlug($locale),
        ]);
    }
}
