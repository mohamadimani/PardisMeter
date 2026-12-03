<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Picks the best site locale for a visitor based on their country:
 *   Afghanistan (AF) → Pashto (ps), or Persian (fa) if Pashto is off
 *   Pakistan    (PK) → Urdu   (ur), or English (en) if Urdu is off
 *   Iran        (IR) → Persian(fa)
 *   everyone else    → the x-default locale (config: locales.x_default)
 *
 * Country is detected (in order) from a CDN/proxy header (Cloudflare etc.) or,
 * as a fallback, a cached ip-api.com lookup. Any failure falls back to the
 * x-default locale so the site never breaks over geo detection. Used only on
 * the "/" redirect.
 */
class GeoLocale
{
    /**
     * Country ISO-3166 alpha-2 → site locales in order of preference; the
     * first one that is switched on wins. The second choice matters once a
     * language is turned off: Afghans read Persian (Dari), while Persian is
     * no help to a visitor from Pakistan, who is far better served in English.
     */
    protected const COUNTRY_LOCALE = [
        'AF' => ['ps', 'fa'],
        'PK' => ['ur', 'en'],
        'IR' => ['fa'],
    ];

    public static function forRequest(Request $request): string
    {
        $country = static::country($request);

        foreach (static::COUNTRY_LOCALE[$country] ?? [] as $locale) {
            if (Locales::isEnabled($locale)) {
                return $locale;
            }
        }

        // Every other country → whatever the markup already advertises as x-default.
        //
        // These two must agree. Googlebot crawls almost entirely from US IPs, so
        // hardcoding 'en' here sent every crawl of "/" to /en while the sitemap,
        // canonical and hreflang tags all declared /fa as x-default. Google reads
        // that contradiction as an unreliable hreflang cluster, and the Persian
        // pages — the ones the audience actually searches for — lose the root's
        // authority to a page nobody is looking for.
        $xDefault = Locales::xDefault();

        return Locales::isEnabled($xDefault) ? $xDefault : Locales::default();
    }

    /** Best-effort 2-letter country code for the visitor, or null. */
    public static function country(Request $request): ?string
    {
        try {
            // 1) CDN / proxy headers (Cloudflare, CloudFront, …) — instant, free.
            foreach (['CF-IPCountry', 'CloudFront-Viewer-Country', 'X-Country-Code'] as $header) {
                $code = strtoupper(trim((string) $request->header($header)));

                if (preg_match('/^[A-Z]{2}$/', $code) && $code !== 'XX') {
                    return $code;
                }
            }

            $ip = $request->ip();

            if (! $ip || static::isPrivateIp($ip)) {
                return null;
            }

            // 2) Cached external lookup (runs only on the "/" redirect, rarely).
            $code = Cache::remember("geo_country_{$ip}", now()->addDay(), function () use ($ip) {
                try {
                    $response = Http::timeout(2)->get("http://ip-api.com/json/{$ip}", [
                        'fields' => 'status,countryCode',
                    ]);

                    if ($response->ok() && $response->json('status') === 'success') {
                        return strtoupper((string) $response->json('countryCode'));
                    }
                } catch (Throwable) {
                    // ignore — cache the miss below
                }

                return ''; // cache the miss so we don't re-hit the API for a day
            });

            return $code !== '' ? $code : null;
        } catch (Throwable) {
            return null;
        }
    }

    protected static function isPrivateIp(string $ip): bool
    {
        return ! filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );
    }
}
