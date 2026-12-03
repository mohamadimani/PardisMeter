<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

class GalleryImage extends Model
{
    use HasTranslations;

    // ALT (and title/caption) are translatable — alt is mandatory at upload.
    public $translatable = ['alt', 'title', 'caption'];

    protected $fillable = [
        'collection', 'path', 'disk', 'alt', 'title', 'caption',
        'mime', 'size', 'width', 'height', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeCollection(Builder $query, string $collection): Builder
    {
        return $query->where('collection', $collection);
    }

    public function getUrl(): string
    {
        return Storage::disk($this->disk ?: 'public')->url($this->path);
    }

    public function altText(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return $this->getTranslation('alt', $locale, false)
            ?: $this->getTranslation('alt', config('locales.fallback'), false)
            ?: '';
    }
}
