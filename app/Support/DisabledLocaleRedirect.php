<?php

namespace App\Support;

use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\RealEstateProject;
use App\Models\Service;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Throwable;

/**
 * The URL a request for a switched-off language should move to permanently.
 *
 * Pages Google indexed in that language keep their ranking only if each one
 * 301s to its own counterpart. Sending them all to the home page reads as a
 * soft 404 and throws that away. So an old localized article URL goes to the matching
 * article in the replacement language, under that language's slug.
 */
class DisabledLocaleRedirect
{
    /**
     * Route name → [model, listing route used when the record has no
     * translation in the target language].
     */
    protected const SLUG_ROUTES = [
        'articles.show' => [Article::class, 'articles.index'],
        'articles.category' => [Category::class, 'articles.index'],
        'articles.tag' => [Tag::class, 'articles.index'],
        'services.show' => [Service::class, 'services.index'],
        'projects.show' => [RealEstateProject::class, 'projects.index'],
        'page.show' => [Page::class, 'home'],
    ];

    public static function url(Request $request, string $from, string $to): string
    {
        $route = $request->route();
        $name = $route?->getName();

        try {
            if (isset(self::SLUG_ROUTES[$name])) {
                [$model, $listing] = self::SLUG_ROUTES[$name];
                $record = self::findBySlug($model, (string) $route->parameter('slug'), $from);

                $url = $record && $record->hasSlugIn($to)
                    ? $record->getUrl($to)
                    : route($listing, ['locale' => $to]);
            } elseif ($name !== null) {
                $url = route($name, array_merge($route->parameters(), ['locale' => $to]));
            } else {
                $url = url('/' . $to);
            }
        } catch (Throwable) {
            $url = url('/' . $to);
        }

        $query = $request->getQueryString();

        return $query ? $url . '?' . $query : $url;
    }

    /**
     * The slug in the URL is normally the disabled language's own, but links
     * built with routeSlug() fall back to another language's slug when a
     * record was never translated — so every language is tried, its own first.
     */
    protected static function findBySlug(string $model, string $slug, string $from): ?Model
    {
        if ($slug === '') {
            return null;
        }

        foreach (array_unique([$from, ...Locales::codes()]) as $locale) {
            $record = $model::query()->where("slug->{$locale}", $slug)->first();

            if ($record) {
                return $record;
            }
        }

        return null;
    }
}
