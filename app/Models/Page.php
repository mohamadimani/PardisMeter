<?php

namespace App\Models;

use App\Support\Concerns\HasTranslatableSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Page extends Model
{
    use HasTranslations;
    use HasTranslatableSlug;

    protected string $slugSource = 'title';

    public $translatable = [
        'title', 'slug', 'excerpt', 'body', 'featured_image_alt',
        'meta_title', 'meta_description', 'meta_keywords',
    ];

    protected $fillable = [
        'title', 'slug', 'excerpt', 'body', 'template',
        'featured_image', 'featured_image_alt',
        'is_published', 'published_at', 'sort_order',
        'meta_title', 'meta_description', 'meta_keywords',
        'og_image', 'canonical_url', 'is_indexable',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'is_indexable' => 'boolean',
        'published_at' => 'datetime',
        'sort_order' => 'integer',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function getUrl(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return route('page.show', [
            'locale' => $locale,
            'slug' => $this->routeSlug($locale),
        ]);
    }
}
