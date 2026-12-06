<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\InvestorAuthController;
use App\Http\Controllers\InvestorPanelController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\RealEstateController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\EnsureInvestor;
use App\Http\Middleware\SetLocale;
use App\Support\Locales;
use Illuminate\Support\Facades\Route;

Route::get('sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::post('analytics/beacon', \App\Http\Controllers\AnalyticsBeaconController::class)
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->name('analytics.beacon');

Route::get('admin/pricing-requests/{record}/print', function (App\Models\PricingRequest $record) {
    abort_unless(auth()->user()?->hasPermission('pricing_requests'), 403);

    return response()->view('filament.pricing-request-print', ['record' => $record]);
})
    ->middleware(['web', \Filament\Http\Middleware\Authenticate::class])
    ->name('admin.pricing-requests.print');

Route::get('admin/impersonate/leave', function () {
    App\Support\Impersonation::stop();

    return redirect()->to(App\Filament\Resources\UserResource::getUrl('index'));
})
    ->middleware(['web', \Filament\Http\Middleware\Authenticate::class])
    ->name('admin.impersonate.leave');

Route::get('/', function () {
    $request = request();
    $query = $request->getQueryString() ? '?' . $request->getQueryString() : '';
    $chosen = $request->cookie('site_locale');

    if (Locales::isEnabled($chosen)) {
        return redirect('/' . $chosen . $query);
    }

    return redirect('/' . App\Support\GeoLocale::forRequest($request) . $query);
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

        Route::get('projects', [RealEstateController::class, 'index'])->name('projects.index');
        Route::get('projects/{slug}', [RealEstateController::class, 'show'])->name('projects.show');
        Route::post('projects/{slug}/invest', [InvestmentController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('investments.store');

        // Investor accounts (separate from admin users).
        Route::get('investor/login', [InvestorAuthController::class, 'showLogin'])->name('investor.login');
        Route::post('investor/login', [InvestorAuthController::class, 'login'])->middleware('throttle:10,1')->name('investor.login.submit');
        Route::get('investor/register', [InvestorAuthController::class, 'showRegister'])->name('investor.register');
        Route::post('investor/register', [InvestorAuthController::class, 'register'])->middleware('throttle:10,1')->name('investor.register.submit');
        Route::post('investor/logout', [InvestorAuthController::class, 'logout'])->name('investor.logout');

        // Investor panel (requires an investor login).
        Route::middleware(EnsureInvestor::class)->prefix('investor')->group(function () {
            Route::get('panel', [InvestorPanelController::class, 'index'])->name('investor.panel');
            Route::get('investments/{code}', [InvestorPanelController::class, 'show'])->name('investor.investments.show');
            Route::post('investments/{code}/cancel', [InvestorPanelController::class, 'cancel'])->name('investor.investments.cancel');
        });

        // Restore the article catalogue routes; the old redirects sent visitors back home.
        Route::get('articles', [ArticleController::class, 'index'])->name('articles.index');
        Route::get('articles/category/{slug}', [ArticleController::class, 'category'])->name('articles.category');
        Route::get('articles/tag/{slug}', [ArticleController::class, 'tag'])->name('articles.tag');
        Route::get('articles/{slug}', [ArticleController::class, 'show'])->name('articles.show');

        Route::get('{slug}', [PageController::class, 'show'])->name('page.show');
    });
