<?php

namespace App\Support\Concerns;

use App\Support\Locales;

/**
 * Auto-generates a per-locale slug (stored as a translatable JSON column) from
 * a source field. Keeps any slug the admin sets by hand, normalises it, and
 * guarantees uniqueness per locale. Works with Persian/Arabic/Urdu/Pashto
 * scripts by preserving Unicode letters instead of transliterating them away.
 *
 * A model using this trait may define:
 *   protected string $slugSource = 'title';  // source translatable field
 *   protected string $slugField  = 'slug';   // target translatable field
 */
trait HasTranslatableSlug
{
    public static function bootHasTranslatableSlug(): void
    {
        static::saving(function ($model) {
            $model->generateTranslatableSlugs();
        });
    }

    protected function slugSourceField(): string
    {
        return property_exists($this, 'slugSource') ? $this->slugSource : 'title';
    }

    protected function slugTargetField(): string
    {
        return property_exists($this, 'slugField') ? $this->slugField : 'slug';
    }

    public function generateTranslatableSlugs(): void
    {
        $sourceField = $this->slugSourceField();
        $slugField = $this->slugTargetField();

        $sources = $this->getTranslations($sourceField);
        $slugs = $this->getTranslations($slugField);

        foreach (Locales::codes() as $locale) {
            $manual = $slugs[$locale] ?? null;

            if (filled($manual)) {
                $slugs[$locale] = $this->makeUniqueSlug($this->slugify($manual, $locale), $locale, $slugField);
                continue;
            }

            $source = $sources[$locale] ?? null;
            if (blank($source)) {
                continue;
            }

            $slugs[$locale] = $this->makeUniqueSlug($this->slugify($source, $locale), $locale, $slugField);
        }

        $this->setTranslations($slugField, $slugs);
    }

    /**
     * Unicode-aware slug: lowercases, turns spaces & ZWNJ into hyphens and
     * strips everything that is not a letter, number or hyphen.
     */
    protected function slugify(string $value, string $locale): string
    {
        $value = trim($value);
        // spaces, underscores and ZWNJ (U+200C, very common in Persian) -> hyphen
        $value = preg_replace('/[\s_\x{200c}]+/u', '-', $value);
        // drop anything that is not a unicode letter/number or hyphen
        $value = preg_replace('/[^\p{L}\p{N}\-]+/u', '', $value);
        $value = preg_replace('/-+/', '-', $value);
        $value = trim($value, '-');
        $value = mb_strtolower($value, 'UTF-8');

        return $value !== '' ? $value : (string) ($this->getKey() ?? 'item');
    }

    protected function makeUniqueSlug(string $slug, string $locale, string $field): string
    {
        $original = $slug;
        $suffix = 2;

        while ($this->slugAlreadyUsed($slug, $locale, $field)) {
            $slug = $original . '-' . $suffix++;
        }

        return $slug;
    }

    protected function slugAlreadyUsed(string $slug, string $locale, string $field): bool
    {
        return static::query()
            ->where("{$field}->{$locale}", $slug)
            ->when($this->exists, fn ($q) => $q->whereKeyNot($this->getKey()))
            ->exists();
    }

    /**
     * A guaranteed non-empty slug for building a route: requested locale first,
     * then fallback, default, any translated locale, and finally the key. This
     * prevents "Missing required parameter" errors for partially-translated rows.
     */
    public function routeSlug(?string $locale = null): string
    {
        $field = $this->slugTargetField();
        $locale = $locale ?: app()->getLocale();

        $candidates = array_values(array_unique(array_merge(
            [$locale, config('locales.fallback'), config('locales.default')],
            Locales::codes(),
        )));

        foreach ($candidates as $candidate) {
            $slug = $this->getTranslation($field, $candidate, false);
            if (filled($slug)) {
                return $slug;
            }
        }

        return (string) $this->getKey();
    }

    /** Whether this record has a slug (is translated) in the given locale. */
    public function hasSlugIn(?string $locale = null): bool
    {
        $locale = $locale ?: app()->getLocale();

        return filled($this->getTranslation($this->slugTargetField(), $locale, false));
    }

    /** Only records that actually have a slug in the given locale. */
    public function scopeTranslatedIn($query, ?string $locale = null)
    {
        $locale = $locale ?: app()->getLocale();
        $field = property_exists($this, 'slugField') ? $this->slugField : 'slug';

        return $query
            ->whereNotNull("{$field}->{$locale}")
            ->where("{$field}->{$locale}", '!=', '');
    }
}
