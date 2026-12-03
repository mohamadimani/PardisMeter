<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\SetLocale;
use App\Support\Locales;
use Illuminate\Support\Facades\Route;

/*
| SEO endpoints (locale-independent)
*/

Route::get('sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('robots.txt', [SitemapController::class, 'robots'])->name('robots');

// Web app manifest for the installable app (App\Http\Controllers\AppController).
Route::get('manifest.webmanifest', [\App\Http\Controllers\AppController::class, 'manifest'])->name('app.manifest');

/*
| Analytics beacon — confirms a real browser rendered a page.
|
| Outside the locale group because it is not a page, and CSRF-exempt because
| navigator.sendBeacon cannot attach a token. That is safe here: the endpoint
| only sets a boolean on a row whose id is already held server-side in a
| ten-minute cache entry, and accepts nothing an attacker could use.
*/
Route::post('analytics/beacon', \App\Http\Controllers\AnalyticsBeaconController::class)
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->name('analytics.beacon');

/*
| Printable estimate for one pricing request.
|
| Lives outside the locale group because it is an admin tool, not a public page,
| and it is behind the panel's own auth middleware — a request sheet carries a
| customer's name and phone number and must not be readable by its id alone.
*/
Route::get('admin/pricing-requests/{record}/print', function (App\Models\PricingRequest $record) {
    // Outside Filament, so the panel's section check has to be repeated here.
    abort_unless(auth()->user()?->hasPermission('pricing_requests'), 403);

    return response()->view('filament.pricing-request-print', ['record' => $record]);
})
    ->middleware(['web', \Filament\Http\Middleware\Authenticate::class])
    ->name('admin.pricing-requests.print');

/*
| Back from "log in as this user" to the super admin who started it.
|
| A plain GET so it can sit in the panel's user menu. It can only ever return
| to the account id stored when the switch began (see App\Support\Impersonation),
| so a forged request can do no more than end the switch early.
*/
Route::get('admin/impersonate/leave', function () {
    App\Support\Impersonation::stop();

    return redirect()->to(App\Filament\Resources\UserResource::getUrl('index'));
})
    ->middleware(['web', \Filament\Http\Middleware\Authenticate::class])
    ->name('admin.impersonate.leave');

/*
| Root -> preferred/default locale
*/
/*
| Tracked advertising links: /go/divar → counts the click, then forwards to the
| link's page with utm_* tags (App\Models\CampaignLink). Outside the locale
| group: "go" is not a locale, and the link is the same in every language.
*/
Route::get('go/{slug}', App\Http\Controllers\CampaignLinkController::class)
    ->where('slug', '[A-Za-z0-9_-]+')
    ->name('campaign.go');

Route::get('/', function () {
    $request = request();

    // The query string travels with the redirect: a tagged link to the bare
    // domain (…/?utm_source=divar) would otherwise lose its tags here, before
    // the visit is ever recorded.
    $query = $request->getQueryString() ? '?' . $request->getQueryString() : '';

    // 1) A returning visitor who already picked a language keeps it.
    $chosen = $request->cookie('site_locale');
    if (Locales::isEnabled($chosen)) {
        return redirect('/' . $chosen . $query);
    }

    // 2) Otherwise choose by country: AF→ps, PK→ur, IR→fa, everyone else→en.
    return redirect('/' . App\Support\GeoLocale::forRequest($request) . $query);
});

/*
| Localised public site. Every URL is prefixed with a supported locale code.
*/
Route::prefix('{locale}')
    ->where(['locale' => implode('|', Locales::codes())])
    ->middleware(SetLocale::class)
    ->group(function () {
        Route::get('/', [HomeController::class, 'index'])->name('home');

        Route::get('contact', [ContactController::class, 'index'])->name('contact');

        // Launcher page of the installable app (the manifest start_url).
        Route::get('app', [\App\Http\Controllers\AppController::class, 'index'])->name('app');

        Route::get('quote', [QuoteController::class, 'index'])->name('quote');

        Route::get('pricing', [PricingController::class, 'index'])->name('pricing');
        Route::post('pricing', [PricingController::class, 'store'])->name('pricing.store');

        // Product page for مطب یار (Persian only; other locales redirect to it).
        Route::get('matabyar', [\App\Http\Controllers\MatabyarController::class, 'show'])->name('matabyar');

        // Festival landing pages (Black Friday, …) — App\Models\Festival.
        Route::get('offer/{slug}', [\App\Http\Controllers\FestivalController::class, 'show'])->name('festival.show');
        Route::post('offer/{slug}', [\App\Http\Controllers\FestivalController::class, 'order'])
            ->middleware('throttle:10,1')->name('festival.order');
        Route::get('offer/{slug}/callback', [\App\Http\Controllers\FestivalController::class, 'callback'])->name('festival.callback');

        Route::get('services', [ServiceController::class, 'index'])->name('services.index');
        Route::get('services/{slug}', [ServiceController::class, 'show'])->name('services.show');

        Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::get('projects/{slug}', [ProjectController::class, 'show'])->name('projects.show');

        Route::get('articles', [ArticleController::class, 'index'])->name('articles.index');
        Route::get('articles/category/{slug}', [ArticleController::class, 'category'])->name('articles.category');
        Route::get('articles/tag/{slug}', [ArticleController::class, 'tag'])->name('articles.tag');
        Route::get('articles/{slug}', [ArticleController::class, 'show'])->name('articles.show');

        // Generic CMS pages (about us, privacy, ...) — keep LAST so it doesn't
        // shadow the named routes above.
        Route::get('{slug}', [PageController::class, 'show'])->name('page.show');
    });
