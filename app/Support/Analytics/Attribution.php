<?php

namespace App\Support\Analytics;

use App\Models\Visit;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Throwable;

/**
 * Which source brought the person who just sent a form.
 *
 * Deliberately without a cookie, like the rest of the analytics: the sender is
 * matched to their own page views by the same per-day visitor key TrackVisit
 * records (a hash of IP, user agent, date and app key). So attribution covers
 * the day of the visit — someone who arrives from Divar and orders the same
 * day is credited to Divar; someone who comes back directly the next day is
 * "direct". The latest visit that came from somewhere (not internal, not
 * direct) wins.
 */
class Attribution
{
    /** Same key as TrackVisit::visitorKey() and the beacon's view composer. */
    public static function visitorKey(Request $request): string
    {
        return hash('sha256', implode('|', [
            $request->ip() ?? '',
            $request->userAgent() ?? '',
            now()->toDateString(),
            config('app.key'),
        ]));
    }

    /**
     * @return array{source: string, source_campaign: ?string}|null
     *         null when the sender has no recorded visit today at all
     */
    public static function forRequest(Request $request): ?array
    {
        try {
            $visits = Visit::query()
                ->where('visitor_key', static::visitorKey($request))
                ->where('created_at', '>=', CarbonImmutable::today());

            $from = (clone $visits)
                ->whereNotIn('referer_type', ['internal', 'direct'])
                ->latest('id')
                ->first(['utm_source', 'utm_campaign', 'search_engine', 'referer_host']);

            if ($from) {
                return [
                    'source' => Sources::key($from->utm_source ?: $from->search_engine ?: $from->referer_host),
                    'source_campaign' => $from->utm_campaign ?: null,
                ];
            }

            return $visits->exists() ? ['source' => 'direct', 'source_campaign' => null] : null;
        } catch (Throwable) {
            // Attribution is a nice-to-have; it must never stop a form being saved.
            return null;
        }
    }
}
