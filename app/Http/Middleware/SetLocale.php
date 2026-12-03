<?php

namespace App\Http\Middleware;

use App\Support\DisabledLocaleRedirect;
use App\Support\Locales;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the {locale} route prefix, sets the app locale + Carbon locale,
 * pins the default {locale} for URL generation and shares direction with views.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');

        if (! Locales::isSupported($locale)) {
            $locale = Locales::default();
        }

        // A disabled language is not served. Page views move permanently to the
        // same page in its replacement language, so indexed URLs keep their
        // ranking; anything else (a stale form post) just lands on that home.
        if (! Locales::isEnabled($locale)) {
            $to = Locales::replacementFor($locale);

            return $request->isMethodSafe()
                ? redirect()->to(DisabledLocaleRedirect::url($request, $locale, $to), 301)
                : redirect()->to('/' . $to);
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);

        // Every route() call keeps the current locale unless explicitly overridden.
        URL::defaults(['locale' => $locale]);

        view()->share('currentLocale', $locale);
        view()->share('direction', Locales::direction($locale));

        $response = $next($request);

        // Remember the language the visitor is actually viewing, so the "/"
        // redirect honours their choice next time instead of re-guessing by IP.
        $response->headers->setCookie(
            cookie('site_locale', $locale, 60 * 24 * 365) // 1 year
        );

        return $response;
    }
}
