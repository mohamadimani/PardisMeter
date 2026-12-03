<?php

namespace App\Support\Analytics;

use App\Models\Visit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Every figure the dashboard shows, in one place.
 *
 * Each method is cached for a couple of minutes. The panel renders several
 * widgets at once and most of them ask overlapping questions of the same table;
 * without this, opening the page fires a dozen aggregate queries over what will
 * eventually be a large table, every single time it is refreshed.
 */
class Stats
{
    public const CACHE_SECONDS = 120;

    public function __construct(
        protected CarbonImmutable $from,
        protected CarbonImmutable $to,
    ) {
    }

    public static function forDays(int $days): self
    {
        return new self(
            CarbonImmutable::today()->subDays(max(0, $days - 1))->startOfDay(),
            CarbonImmutable::today()->endOfDay(),
        );
    }

    public static function forRange(CarbonImmutable $from, CarbonImmutable $to): self
    {
        return new self($from->startOfDay(), $to->endOfDay());
    }

    protected function cacheKey(string $suffix): string
    {
        return 'stats:' . $this->from->timestamp . ':' . $this->to->timestamp . ':' . $suffix;
    }

    protected function remember(string $key, \Closure $callback): mixed
    {
        return Cache::remember($this->cacheKey($key), self::CACHE_SECONDS, $callback);
    }

    protected function base()
    {
        return Visit::query()->betweenRange($this->from, $this->to);
    }

    /**
     * Headline numbers.
     *
     * Three different counts on purpose, because they answer different
     * questions and conflating them is how analytics lies:
     *   views    — every page served, crawlers included
     *   people   — distinct visitors whose browser ran the beacon
     *   bots     — traffic that identified itself as a crawler
     *
     * @return array{views:int, human_views:int, bot_views:int, visitors:int, people:int, sessions:int, bot_share:float}
     */
    public function summary(): array
    {
        return $this->remember('summary', function () {
            $row = $this->base()
                ->selectRaw('COUNT(*) as views')
                ->selectRaw('SUM(is_bot) as bot_views')
                ->selectRaw('SUM(is_human_verified) as human_views')
                ->selectRaw('COUNT(DISTINCT visitor_key) as visitors')
                ->selectRaw('COUNT(DISTINCT session_key) as sessions')
                ->first();

            $people = $this->base()->humans()->distinct()->count('visitor_key');

            $views = (int) $row->views;
            $bots = (int) $row->bot_views;

            return [
                'views' => $views,
                'human_views' => (int) $row->human_views,
                'bot_views' => $bots,
                'visitors' => (int) $row->visitors,
                'people' => $people,
                'sessions' => (int) $row->sessions,
                'bot_share' => $views > 0 ? round($bots / $views * 100, 1) : 0.0,
            ];
        });
    }

    /** Same numbers for the equally long window immediately before this one. */
    public function previousSummary(): array
    {
        $length = $this->from->diffInDays($this->to) + 1;

        return (new self(
            $this->from->subDays($length),
            $this->from->subSecond(),
        ))->summary();
    }

    /**
     * Day-by-day series for the trend chart.
     *
     * @return array{labels:array<int,string>, views:array<int,int>, people:array<int,int>, bots:array<int,int>}
     */
    public function daily(): array
    {
        return $this->remember('daily', function () {
            $rows = $this->base()
                ->selectRaw('DATE(created_at) as d')
                ->selectRaw('COUNT(*) as views')
                ->selectRaw('SUM(is_bot) as bots')
                ->selectRaw('COUNT(DISTINCT CASE WHEN is_human_verified = 1 THEN visitor_key END) as people')
                ->groupBy('d')
                ->orderBy('d')
                ->get()
                ->keyBy('d');

            $labels = $views = $people = $bots = [];

            // Walked day by day rather than taken from the query, so a day with
            // no traffic shows as a zero instead of vanishing and making the
            // chart compress time.
            for ($day = $this->from; $day->lte($this->to); $day = $day->addDay()) {
                $key = $day->toDateString();
                $row = $rows->get($key);

                $labels[] = \App\Support\LocalizedDate::toJalaliDateTime($day, 'MM/dd') ?? $day->format('m/d');
                $views[] = (int) ($row->views ?? 0);
                $people[] = (int) ($row->people ?? 0);
                $bots[] = (int) ($row->bots ?? 0);
            }

            return compact('labels', 'views', 'people', 'bots');
        });
    }

    /**
     * Top values of one column among non-bot traffic.
     *
     * @return Collection<int, object{value:string, views:int, visitors:int}>
     */
    public function breakdown(string $column, int $limit = 10, bool $entriesOnly = false): Collection
    {
        return $this->remember("breakdown:{$column}:{$limit}:" . (int) $entriesOnly, function () use ($column, $limit, $entriesOnly) {
            $query = $this->base()
                ->notBots()
                ->whereNotNull($column)
                ->where($column, '!=', '');

            if ($entriesOnly) {
                $query->entries();
            }

            return $query->groupBy($column)
                ->selectRaw("{$column} as value")
                ->selectRaw('COUNT(*) as views')
                ->selectRaw('COUNT(DISTINCT visitor_key) as visitors')
                ->orderByDesc('views')
                ->limit($limit)
                ->get();
        });
    }

    /** Which crawlers, and how much of the traffic they account for. */
    public function bots(int $limit = 10): Collection
    {
        return $this->remember("bots:{$limit}", fn () => $this->base()
            ->bots()
            ->whereNotNull('bot_name')
            ->groupBy('bot_name')
            ->selectRaw('bot_name as value')
            ->selectRaw('COUNT(*) as views')
            ->orderByDesc('views')
            ->limit($limit)
            ->get());
    }

    /**
     * Arrivals per named source — "divar", "google", "direct"… — folding a
     * tagged link's utm_source, a known site's name and a bare referring host
     * into one key (Sources::KEY_SQL). Only entries count: moving between pages
     * of the site is not arriving from anywhere.
     *
     * @return Collection<int, object{value:string, views:int, visitors:int}>
     */
    public function sourceNames(int $limit = 12): Collection
    {
        return $this->remember("source-names:{$limit}", fn () => $this->base()
            ->notBots()
            ->entries()
            ->selectRaw(Sources::KEY_SQL . ' as value')
            ->selectRaw('COUNT(*) as views')
            ->selectRaw('COUNT(DISTINCT visitor_key) as visitors')
            ->groupBy('value')
            ->orderByDesc('views')
            ->limit($limit)
            ->get());
    }

    /**
     * Messages and requests per source in the same window — the figure that
     * says which advertising actually brought customers, not just visits.
     *
     * @return Collection<int, object{value:string, views:int}>  views = lead count
     */
    public function leadSources(): Collection
    {
        return $this->remember('lead-sources', function () {
            $counts = [];

            foreach ([\App\Models\ContactMessage::class, \App\Models\QuoteRequest::class, \App\Models\PricingRequest::class] as $model) {
                // Until the migration has run on the server there is no column.
                if (! \Illuminate\Support\Facades\Schema::hasColumn((new $model)->getTable(), 'source')) {
                    continue;
                }

                $model::query()
                    ->whereBetween('created_at', [$this->from, $this->to])
                    ->selectRaw("COALESCE(NULLIF(source, ''), 'unknown') as value")
                    ->selectRaw('COUNT(*) as total')
                    ->groupBy('value')
                    ->get()
                    ->each(function ($row) use (&$counts) {
                        $counts[$row->value] = ($counts[$row->value] ?? 0) + (int) $row->total;
                    });
            }

            arsort($counts);

            return collect($counts)->map(fn ($n, $key) => (object) ['value' => $key, 'views' => $n])->values();
        });
    }

    /** Anyone whose beacon fired in the last few minutes. Not cached. */
    public static function liveVisitors(int $minutes = 5): int
    {
        return Visit::query()
            ->where('created_at', '>=', now()->subMinutes($minutes))
            ->humans()
            ->distinct()
            ->count('visitor_key');
    }

    /** Average seconds on page, over views where the beacon reported one. */
    public function averageTimeOnPage(): ?int
    {
        return $this->remember('avg-time', function () {
            $avg = $this->base()->humans()->whereNotNull('time_on_page')
                ->where('time_on_page', '>', 0)
                ->where('time_on_page', '<', 3600)   // a forgotten open tab is not a reader
                ->avg('time_on_page');

            return $avg === null ? null : (int) round($avg);
        });
    }

    /**
     * Share of sessions that saw exactly one page.
     *
     * Counted over sessions rather than views, which is what makes it a bounce
     * rate rather than a restatement of the view count.
     */
    public function bounceRate(): ?float
    {
        return $this->remember('bounce', function () {
            $sessions = $this->base()->notBots()
                ->selectRaw('session_key, COUNT(*) as views')
                ->groupBy('session_key')
                ->get();

            if ($sessions->isEmpty()) {
                return null;
            }

            $single = $sessions->where('views', 1)->count();

            return round($single / $sessions->count() * 100, 1);
        });
    }
}
