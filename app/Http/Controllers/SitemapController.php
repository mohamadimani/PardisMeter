<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\Project;
use App\Models\Service;
use App\Support\Locales;
use App\Support\SiteSettings;

class SitemapController extends Controller
{
    public function index()
    {
        $entries = [];

        // Static, always-present routes
        foreach (['home', 'services.index', 'projects.index', 'articles.index', 'contact'] as $routeName) {
            $entries[] = $this->entry(fn ($l) => route($routeName, ['locale' => $l]), null, $routeName === 'home' ? '1.0' : '0.8');
        }

        // Persian-only product page: one URL, no language alternates.
        $entries[] = [
            'loc' => route('matabyar', ['locale' => 'fa']),
            'lastmod' => null,
            'priority' => '0.9',
            'alternates' => [],
        ];

        Service::query()->active()->translatedIn()->get()->each(function (Service $s) use (&$entries) {
            $entries[] = $this->entry(fn ($l) => $s->getUrl($l), $s->updated_at, '0.7');
        });

        Project::query()->active()->translatedIn()->get()->each(function (Project $p) use (&$entries) {
            $entries[] = $this->entry(fn ($l) => $p->getUrl($l), $p->updated_at, '0.7');
        });

        Page::query()->published()->translatedIn()->get()->each(function (Page $p) use (&$entries) {
            $entries[] = $this->entry(fn ($l) => $p->getUrl($l), $p->updated_at, '0.6');
        });

        Category::query()->type('article')->active()->translatedIn()->get()->each(function (Category $c) use (&$entries) {
            $entries[] = $this->entry(fn ($l) => $c->getUrl($l), $c->updated_at, '0.6');
        });

        Article::query()->published()->translatedIn()->latest('published_at')->get()->each(function (Article $a) use (&$entries) {
            $entries[] = $this->entry(fn ($l) => $a->getUrl($l), $a->updated_at, '0.7');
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
            ->mapWithKeys(fn ($l) => [Locales::hreflang($l) => $urlFor($l)])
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
