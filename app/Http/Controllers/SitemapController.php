<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\RealEstateProject;
use App\Support\Locales;
use App\Support\SiteSettings;

class SitemapController extends Controller
{
    public function index()
    {
        $entries = [];

        foreach (['home', 'projects.index', 'contact'] as $routeName) {
            $entries[] = $this->entry(
                fn ($locale) => route($routeName, ['locale' => $locale]),
                null,
                $routeName === 'home' ? '1.0' : '0.8',
            );
        }

        Page::query()->published()->translatedIn()->get()->each(function (Page $page) use (&$entries) {
            $entries[] = $this->entry(fn ($locale) => $page->getUrl($locale), $page->updated_at, '0.6');
        });

        RealEstateProject::query()
            ->published()
            ->where('is_indexable', true)
            ->translatedIn(Locales::default())
            ->get()
            ->each(function (RealEstateProject $project) use (&$entries) {
                $alternates = collect(Locales::enabledCodes())
                    ->filter(fn (string $locale) => $project->hasSlugIn($locale))
                    ->mapWithKeys(fn (string $locale) => [
                        Locales::hreflang($locale) => $project->getUrl($locale),
                    ])
                    ->all();

                $xDefaultKey = Locales::hreflang(Locales::xDefault());
                if (isset($alternates[$xDefaultKey])) {
                    $alternates['x-default'] = $alternates[$xDefaultKey];
                }

                $entries[] = [
                    'loc' => $project->getUrl(Locales::default()),
                    'lastmod' => $project->updated_at?->toAtomString(),
                    'priority' => '0.7',
                    'alternates' => $alternates,
                ];
            });

        return response()
            ->view('sitemap', ['entries' => $entries])
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }

    public function robots()
    {
        $custom = SiteSettings::get('robots_txt');

        if ($custom) {
            return response($custom, 200, ['Content-Type' => 'text/plain']);
        }

        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /livewire',
            '',
            'Sitemap: ' . url('sitemap.xml'),
        ];

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain']);
    }

    /**
     * @param  callable(string):string  $urlFor
     */
    protected function entry(callable $urlFor, $lastmod = null, string $priority = '0.5'): array
    {
        $alternates = collect(Locales::enabledCodes())
            ->mapWithKeys(fn ($locale) => [Locales::hreflang($locale) => $urlFor($locale)])
            ->all();

        $alternates['x-default'] = $urlFor(Locales::xDefault());

        return [
            'loc' => $urlFor(Locales::default()),
            'lastmod' => $lastmod ? $lastmod->toAtomString() : null,
            'priority' => $priority,
            'alternates' => $alternates,
        ];
    }
}
