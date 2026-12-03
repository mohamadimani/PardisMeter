<?php

namespace App\Models;

use App\Support\Concerns\HasTranslatableSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Translatable\HasTranslations;

class Tag extends Model
{
    use HasTranslations;
    use HasTranslatableSlug;

    protected string $slugSource = 'name';

    public $translatable = ['name', 'slug'];

    protected $fillable = ['type', 'name', 'slug'];

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class);
    }

    public function getUrl(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return route('articles.tag', [
            'locale' => $locale,
            'slug' => $this->routeSlug($locale),
        ]);
    }
}
