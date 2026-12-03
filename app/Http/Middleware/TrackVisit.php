<?php

namespace App\Http\Middleware;

use App\Models\Visit;
use App\Support\Analytics\GeoIp;
use App\Support\Analytics\Referer;
use App\Support\Analytics\UserAgent;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Records one row per public page view.
 *
 * The write happens in terminate(), after the response has already been sent to
 * the browser. Doing it inline would add a database insert to every request's
 * time-to-first-byte, which on this host is already around 1.5 seconds — the
 * measurement would have degraded the thing it measures.
 *
 * Any failure here is swallowed. Analytics is not worth a 500 on a page the
 * visitor came to read.
 */
class TrackVisit
{
    /** Session window: views closer together than this belong to one visit. */
    protected const SESSION_MINUTES = 30;

    /**
     * Paths never recorded. The admin panel is the owner's own use, and the
     * rest are machine endpoints that would drown the real traffic.
     */
    protected const IGNORED = [
        'admin', 'admin/*',
        'livewire/*',
        'analytics/beacon',
        'sitemap.xml', 'robots.txt',
        'favicon.ico',
        'build/*', 'storage/*', 'css/*', 'js/*', 'images/*',
        '*.png', '*.jpg', '*.jpeg', '*.gif', '*.svg', '*.webp', '*.ico',
        '*.css', '*.js', '*.map', '*.woff', '*.woff2', '*.ttf',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        // Used for duration_ms; LARAVEL_START is set in public/index.php.
        $request->attributes->set('visit_started_at', microtime(true));

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            if (! $this->shouldTrack($request, $response)) {
                return;
            }

            $agent = UserAgent::parse($request->userAgent())->toArray();
            $source = Referer::classify($request->headers->get('referer'), $request->getHost(), $request->query());

            $ip = $request->ip();
            $visitorKey = $this->visitorKey($ip, $request->userAgent());

            $visit = Visit::create([
                'ip_address' => $ip,
                'visitor_key' => $visitorKey,
                'session_key' => $this->sessionKey($visitorKey),
                'user_id' => $request->user()?->id,

                'method' => $request->method(),
                'path' => Str::limit('/' . ltrim($request->path(), '/'), 499, ''),
                'query' => Str::limit((string) $request->getQueryString(), 499, '') ?: null,
                'locale' => app()->getLocale(),
                'status' => $response->getStatusCode(),
                'duration_ms' => $this->durationMs($request),

                ...$source,
                ...$agent,

                'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
                'country' => GeoIp::country($ip),
                'created_at' => now(),
            ]);

            // The beacon needs to know which row to confirm. A short-lived cache
            // entry keyed by visitor rather than a cookie: no consent banner, and
            // nothing is written to the visitor's machine.
            Cache::put('visit:last:' . $visitorKey, $visit->id, now()->addMinutes(10));
        } catch (Throwable) {
            // Deliberately silent — see the class docblock.
        }
    }

    protected function shouldTrack(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET')) {
            return false;
        }

        // A redirect is not a page anyone read. "/" bouncing to "/fa" would
        // otherwise double every single landing.
        if ($response->isRedirection()) {
            return false;
        }

        if ($request->ajax() || $request->wantsJson()) {
            return false;
        }

        if ($request->is(...self::IGNORED)) {
            return false;
        }

        return true;
    }

    /**
     * A stable id for one visitor within one day, without a cookie.
     *
     * The daily salt is the point: the same person gets a different key
     * tomorrow, so this column cannot be used to follow someone over time even
     * though it counts them correctly today.
     */
    protected function visitorKey(?string $ip, ?string $userAgent): string
    {
        return hash('sha256', implode('|', [
            $ip ?? '',
            $userAgent ?? '',
            now()->toDateString(),
            config('app.key'),
        ]));
    }

    /**
     * Reuses the previous session id while the visitor keeps browsing, and
     * starts a new one after 30 idle minutes.
     */
    protected function sessionKey(string $visitorKey): string
    {
        $cacheKey = 'visit:session:' . $visitorKey;
        $session = Cache::get($cacheKey) ?: Str::uuid()->toString();

        Cache::put($cacheKey, $session, now()->addMinutes(self::SESSION_MINUTES));

        return $session;
    }

    protected function durationMs(Request $request): ?int
    {
        $start = $request->attributes->get('visit_started_at')
            ?? (defined('LARAVEL_START') ? LARAVEL_START : null);

        if ($start === null) {
            return null;
        }

        return (int) round((microtime(true) - $start) * 1000);
    }
}
