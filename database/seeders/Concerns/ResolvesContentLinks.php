<?php

namespace Database\Seeders\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Internal links in seeded article bodies, resolved when the seeder runs.
 *
 * Slugs differ between the local database and the live site (and get
 * rewritten by other seeders), so a hardcoded href can silently 404. The body
 * uses placeholders like href="{{cost}}" instead, and each one is looked up
 * by its candidate slugs. A record that cannot be found, or has no
 * translation in that language, links to its listing page rather than to a
 * dead URL.
 */
trait ResolvesContentLinks
{
    /**
     * @param  array<string, array{0: class-string<Model>, 1: list<string>, 2: string}>  $links
     *         key => [model, candidate slugs (any language), fallback path without locale]
     */
    protected function resolveLinks(string $html, string $locale, array $links): string
    {
        foreach ($links as $key => [$model, $slugs, $fallback]) {
            $html = str_replace('{{' . $key . '}}', $this->linkTo($model, $slugs, $locale, $fallback), $html);
        }

        return $html;
    }

    /** Origin-relative path, so the link works whatever APP_URL is set to. */
    protected function linkTo(string $model, array $slugs, string $locale, string $fallback): string
    {
        $record = $model::query()
            ->where(function ($q) use ($slugs) {
                foreach ($slugs as $slug) {
                    $q->orWhere('slug->fa', $slug)->orWhere('slug->en', $slug);
                }
            })
            ->first();

        if ($record && $record->hasSlugIn($locale)) {
            return parse_url($record->getUrl($locale), PHP_URL_PATH) ?: $record->getUrl($locale);
        }

        return '/' . $locale . '/' . ltrim($fallback, '/');
    }
}
