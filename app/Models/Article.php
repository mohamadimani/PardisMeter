<?php

namespace App\Models;

use App\Support\Concerns\HasTranslatableSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

class Article extends Model
{
    use HasTranslations;
    use HasTranslatableSlug;

    protected string $slugSource = 'title';

    public $translatable = [
        'title', 'slug', 'excerpt', 'body', 'featured_image_alt',
        'meta_title', 'meta_description', 'meta_keywords',
    ];

    protected $fillable = [
        'category_id', 'user_id', 'title', 'slug', 'excerpt', 'body',
        'featured_image', 'featured_image_alt',
        'is_published', 'is_featured', 'published_at', 'views', 'reading_time',
        'meta_title', 'meta_description', 'meta_keywords',
        'og_image', 'canonical_url', 'is_indexable',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'is_featured' => 'boolean',
        'is_indexable' => 'boolean',
        'published_at' => 'datetime',
        'views' => 'integer',
        'reading_time' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Article $article) {
            // Estimate reading time from the active-locale body (~200 words/min).
            // Counts whitespace-separated tokens: str_word_count() only sees Latin
            // words, so a Persian article containing one English term scored ~1 word.
            $body = strip_tags((string) $article->getTranslation('body', config('locales.default'), false));
            $words = max(1, count(preg_split('/\s+/u', trim($body), -1, PREG_SPLIT_NO_EMPTY)));
            $article->reading_time = max(1, (int) ceil($words / 200));
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(function ($q) {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function getUrl(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return route('articles.show', [
            'locale' => $locale,
            'slug' => $this->routeSlug($locale),
        ]);
    }

    public function excerptOrTrimmedBody(int $words = 30): string
    {
        $excerpt = (string) $this->getTranslation('excerpt', app()->getLocale(), false);

        if (filled($excerpt)) {
            return $excerpt;
        }

        return Str::words(strip_tags((string) $this->body), $words, '…');
    }
}
