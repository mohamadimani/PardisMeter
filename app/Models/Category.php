<?php

namespace App\Models;

use App\Support\Concerns\HasTranslatableSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Category extends Model
{
    use HasTranslations;
    use HasTranslatableSlug;

    protected string $slugSource = 'name';

    public $translatable = [
        'name', 'slug', 'description', 'image_alt', 'meta_title', 'meta_description',
    ];

    protected $fillable = [
        'parent_id', 'type', 'name', 'slug', 'description',
        'image', 'image_alt', 'is_active', 'sort_order',
        'meta_title', 'meta_description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeType(Builder $query, string $type = 'article'): Builder
    {
        return $query->where('type', $type);
    }

    public function getUrl(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return route('articles.category', [
            'locale' => $locale,
            'slug' => $this->routeSlug($locale),
        ]);
    }
}
