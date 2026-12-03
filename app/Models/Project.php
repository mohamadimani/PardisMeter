<?php

namespace App\Models;

use App\Support\Concerns\HasTranslatableSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Project extends Model
{
    use HasTranslations;
    use HasTranslatableSlug;

    protected string $slugSource = 'title';

    /** Portfolio categories, mirrored by the `projects.categories` lang keys. */
    public const CATEGORIES = [
        'shop', 'corporate', 'personal', 'service', 'crm', 'cms', 'other',
    ];

    public $translatable = [
        'title', 'slug', 'short_description', 'outcome', 'description', 'client', 'role', 'image_alt',
        'meta_title', 'meta_description',
    ];

    protected $fillable = [
        'title', 'slug', 'short_description', 'outcome', 'description', 'client', 'role',
        'category', 'tech', 'project_url', 'repo_url', 'completed_at',
        'image', 'image_alt', 'gallery',
        'is_active', 'is_featured', 'sort_order',
        'meta_title', 'meta_description', 'og_image', 'is_indexable',
    ];

    protected $casts = [
        'tech' => 'array',
        'gallery' => 'array',
        'completed_at' => 'date',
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

    public function scopeCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    /** Translated label for this project's category. */
    public function categoryLabel(): ?string
    {
        if (! $this->category) {
            return null;
        }

        $key = "site.projects.categories.{$this->category}";
        $label = __($key);

        return $label === $key ? $this->category : $label;
    }

    /**
     * The tech list as the panel holds it, with the usual names spelled the
     * usual way: entries are typed by hand, so "laravel 12" and "MySql" sat
     * beside "Laravel 13" on the same page.
     *
     * @return list<string>
     */
    public function techList(): array
    {
        static $names = [
            'laravel' => 'Laravel', 'livewire' => 'Livewire', 'filament' => 'Filament',
            'mysql' => 'MySQL', 'php' => 'PHP', 'zarinpal' => 'ZarinPal', 'vue' => 'Vue',
            'alpine.js' => 'Alpine.js', 'alpinejs' => 'Alpine.js', 'javascript' => 'JavaScript',
            'tailwind' => 'Tailwind', 'css' => 'CSS', 'sqlite' => 'SQLite', 'api' => 'API',
        ];

        return array_values(array_filter(array_map(
            fn ($item) => trim(preg_replace_callback(
                '/[A-Za-z][A-Za-z.]*/',
                fn ($m) => $names[strtolower($m[0])] ?? $m[0],
                (string) $item,
            )),
            $this->tech ?? [],
        )));
    }

    public function getUrl(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return route('projects.show', [
            'locale' => $locale,
            'slug' => $this->routeSlug($locale),
        ]);
    }
}
