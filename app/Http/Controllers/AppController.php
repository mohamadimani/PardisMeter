<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Project;
use App\Support\Locales;
use App\Support\Seo;
use App\Support\SiteSettings;
use App\Support\Themes;

/**
 * The installable Bamboo Web app (PWA).
 *
 * The "app" is the site itself, opened from the home screen: the manifest
 * below makes it installable and points it at /{locale}/app, a launcher page
 * with big tiles for what a customer opens it for (portfolio, prices, a quote,
 * contact) and the owner's way into the panel. Inside the installed app every
 * public page also gets a bottom tab bar (partials/app-tabbar).
 *
 * A native app can come later on top of an API; nothing here stands in its way.
 */
class AppController extends Controller
{
    public function index(string $locale)
    {
        $projects = Project::query()->active()->translatedIn()->featured()
            ->orderBy('sort_order')->latest('completed_at')->take(4)->get();

        $aboutPage = Page::query()->published()->where('template', 'about')->first();
        $aboutUrl = $aboutPage
            ? route('page.show', ['locale' => $locale, 'slug' => $aboutPage->getTranslation('slug', $locale, true)])
            : null;

        $seo = Seo::make()
            ->title(__('site.app.title'))
            ->description(__('site.app.subtitle'))
            ->alternatesForRoute('app');

        return view('pages.app', compact('projects', 'aboutUrl', 'seo'));
    }

    /**
     * Web app manifest. Built per request so the name and colour follow the
     * panel settings, like the rest of the site.
     */
    public function manifest()
    {
        $locale = Locales::default();
        $name = (string) SiteSettings::get('site_name', config('app.name'));

        $manifest = [
            'id' => '/app',
            'name' => $name,
            'short_name' => $name,
            'description' => __('site.app.subtitle', [], $locale),
            'lang' => $locale,
            'dir' => Locales::direction($locale),
            'start_url' => '/' . $locale . '/app?source=app',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#ffffff',
            'theme_color' => Themes::primaryHex(),
            'categories' => ['business', 'productivity'],
            'icons' => [
                ['src' => asset('images/app/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('images/app/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('images/app/maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            // Long-press menu on the home-screen icon. The Android package
            // (TWA) drops any shortcut without an icon.
            'shortcuts' => array_map(fn ($s) => [
                'name' => $s[0],
                'url' => '/' . $locale . '/' . $s[1],
                'icons' => [['src' => asset('images/app/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png']],
            ], [
                [__('site.nav.projects', [], $locale), 'projects'],
                [__('site.nav.pricing', [], $locale), 'pricing'],
                [__('site.app.tile_quote', [], $locale), 'quote'],
                [__('site.nav.contact', [], $locale), 'contact'],
            ]),
        ];

        return response()->json($manifest, 200, [
            'Content-Type' => 'application/manifest+json',
            'Cache-Control' => 'public, max-age=3600',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
