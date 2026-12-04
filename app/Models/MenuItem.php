<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class MenuItem extends Model
{
    use HasTranslations;

    public $translatable = ['label'];

    protected $fillable = [
        'menu_id', 'parent_id', 'label',
        'link_type', 'link_value', 'target', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public const LINK_TYPES = [
        'home' => 'صفحه اصلی',
        'projects' => 'فرصت‌های سرمایه‌گذاری',
        'articles' => 'فهرست مقالات',
        'pricing' => 'قیمت‌گذاری',
        'contact' => 'تماس با ما',
        'page' => 'صفحه',
        'category' => 'دسته‌بندی',
        'article' => 'مقاله',
        'route' => 'مسیر نام‌دار (route)',
        'url' => 'آدرس دلخواه',
    ];

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    /** Resolve this item to a concrete URL for the given locale. */
    /**
     * Per-request memo for menu targets.
     *
     * The header nav, the mobile menu and the footer each render the same menu,
     * so a 'page' item was fetched three times per page load. Keyed by class
     * and id; the array lives only for the request.
     *
     * @var array<string, ?\Illuminate\Database\Eloquent\Model>
     */
    protected static array $targetCache = [];

    protected static function lookup(string $model, $id)
    {
        if (blank($id)) {
            return null;
        }

        return self::$targetCache[$model . ':' . $id] ??= $model::find($id);
    }

    public function resolveUrl(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        /*
         * Every built-in destination goes through safeRoute().
         *
         * A bare route() here throws when the name is unknown, and this method
         * runs from the header partial — which every page renders. So one menu
         * row pointing at a route the server does not know about took the whole
         * site down with "Route [pricing] not defined", not just that one link.
         * That happened on a deploy where the route cache was still stale.
         * An unresolvable item now degrades to '#', like the others already did.
         */
        return match ($this->link_type) {
            'home' => $this->safeRoute('home', $locale),
            'projects' => $this->safeRoute('projects.index', $locale),
            'articles' => $this->safeRoute('articles.index', $locale),
            'pricing' => $this->safeRoute('pricing', $locale),
            'contact' => $this->safeRoute('contact', $locale),
            'page' => optional(self::lookup(Page::class, $this->link_value))->getUrl($locale) ?? '#',
            'category' => optional(self::lookup(Category::class, $this->link_value))->getUrl($locale) ?? '#',
            'article' => optional(self::lookup(Article::class, $this->link_value))->getUrl($locale) ?? '#',
            'route' => $this->safeRoute($this->link_value, $locale),
            default => $this->link_value ?: '#', // 'url'
        };
    }

    protected function safeRoute(?string $name, string $locale): string
    {
        if (! $name) {
            return '#';
        }

        try {
            return route($name, ['locale' => $locale]);
        } catch (\Throwable) {
            return '#';
        }
    }

    /** Named routes that exist in some languages only (route => locales). */
    public const LOCALE_ONLY_ROUTES = [
        'matabyar' => ['fa'],
    ];

    /**
     * Whether the item belongs in this language's menu. A Persian-only product
     * page has nothing to show an English visitor, so its link is left out
     * rather than shown with a Persian label that leads back to Persian.
     */
    public function isAvailableIn(string $locale): bool
    {
        $only = $this->link_type === 'route' ? (self::LOCALE_ONLY_ROUTES[$this->link_value] ?? null) : null;

        return $only === null || in_array($locale, $only, true);
    }

    public function displayLabel(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return $this->getTranslation('label', $locale, false)
            ?: $this->getTranslation('label', config('locales.fallback'), false)
            ?: '—';
    }
}
