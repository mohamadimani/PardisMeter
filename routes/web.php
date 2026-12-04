<?php

use App\\Http\\Controllers\\ArticleController;
use App\\Http\\Controllers\\ContactController;
use App\\Http\\Controllers\\HomeController;
use App\\Http\\Controllers\\PageController;
use App\\Http\\Controllers\\SitemapController;
use App\\Http\\Middleware\\SetLocale;
use App\\Support\\Locales;
use App\\Support\\Seo;
use Illuminate\\Support\\Facades\\Route;

Route::get('sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::post('analytics/beacon', \\App\\Http\\Controllers\\AnalyticsBeaconController::class)
    ->withoutMiddleware([\\Illuminate\\Foundation\\Http\\Middleware\\VerifyCsrfToken::class])
    ->name('analytics.beacon');

Route::get('admin/pricing-requests/{record}/print', function (App\\Models\\PricingRequest $record) {
    abort_unless(auth()->user()?->hasPermission('pricing_requests'), 403);

    return response()->view('filament.pricing-request-print', ['record' => $record]);
})
    ->middleware(['web', \\Filament\\Http\\Middleware\\Authenticate::class])
    ->name('admin.pricing-requests.print');

Route::get('admin/impersonate/leave', function () {
    App\\Support\\Impersonation::stop();

    return redirect()->to(App\\Filament\\Resources\\UserResource::getUrl('index'));
})
    ->middleware(['web', \\Filament\\Http\\Middleware\\Authenticate::class])
    ->name('admin.impersonate.leave');

Route::get('go/{slug}', App\\Http\\Controllers\\CampaignLinkController::class)
    ->where('slug', '[A-Za-z0-9_-]+')
    ->name('campaign.go');

Route::get('/', function () {
    $request = request();
    $query = $request->getQueryString() ? '?' . $request->getQueryString() : '';
    $chosen = $request->cookie('site_locale');

    if (Locales::isEnabled($chosen)) {
        return redirect('/' . $chosen . $query);
    }

    return redirect('/' . App\\Support\\GeoLocale::forRequest($request) . $query);
});

Route::prefix('{locale}')
    ->where(['locale' => implode('|', Locales::codes())])
    ->middleware(SetLocale::class)
    ->group(function () {
        Route::get('/', [HomeController::class, 'index'])->name('home');
        Route::get('contact', [ContactController::class, 'index'])->name('contact');

        // Old product and agency URLs remain as redirects so bookmarks do not break.
        Route::get('app', fn (string $locale) => redirect()->route('home', ['locale' => $locale], 301))->name('app');
        Route::get('quote', fn (string $locale) => redirect()->route('contact', ['locale' => $locale], 301))->name('quote');
        Route::get('pricing', fn (string $locale) => redirect()->route('contact', ['locale' => $locale], 301))->name('pricing');
        Route::post('pricing', fn () => abort(410))->name('pricing.store');
        Route::get('matabyar', fn (string $locale) => redirect()->route('contact', ['locale' => $locale], 301))->name('matabyar');
        Route::get('services', fn (string $locale) => redirect()->route('contact', ['locale' => $locale], 301))->name('services.index');
        Route::get('services/{slug}', fn (string $locale, string $slug) => redirect()->route('contact', ['locale' => $locale], 301))->name('services.show');
        Route::get('offer/{slug}/callback', fn (string $locale, string $slug) => abort(410))->name('festival.callback');
        Route::post('offer/{slug}', fn () => abort(410))->name('festival.order');
        Route::get('offer/{slug}', fn (string $locale, string $slug) => redirect()->route('contact', ['locale' => $locale], 301))->name('festival.show');

        // The old agency portfolio is not an investment offer list. Keep the URL,
        // but show an honest preparation state until the real-estate module is ready.
        Route::get('projects', function (string $locale) {
            $seo = Seo::make()
                ->title($locale === 'fa' ? 'فرصت‌های سرمایه‌گذاری | پردیس متر' : 'Investment Opportunities | Pardis Meter')
                ->description($locale === 'fa'
                    ? 'فرصت‌های سرمایه‌گذاری ملکی پردیس متر پس از تکمیل اطلاعات و بررسی‌ها در این بخش معرفی می‌شوند.'
                    : 'Real estate opportunities will be published here once their information and review are complete.')
                ->alternatesForRoute('projects.index');

            return view('pages.projects.index', compact('seo'));
        })->name('projects.index');
        Route::get('projects/{slug}', fn (string $locale, string $slug) => redirect()->route('projects.index', ['locale' => $locale], 301))->name('projects.show');

        // Keep old article URLs resolvable, but don't publish inherited agency content yet.
        Route::get('articles', fn (string $locale) => redirect()->route('home', ['locale' => $locale], 301))->name('articles.index');
        Route::get('articles/category/{slug}', fn (string $locale, string $slug) => redirect()->route('home', ['locale' => $locale], 301))->name('articles.category');
        Route::get('articles/tag/{slug}', fn (string $locale, string $slug) => redirect()->route('home', ['locale' => $locale], 301))->name('articles.tag');
        Route::get('articles/{slug}', fn (string $locale, string $slug) => redirect()->route('home', ['locale' => $locale], 301))->name('articles.show');

        Route::get('{slug}', [PageController::class, 'show'])->name('page.show');
    });
