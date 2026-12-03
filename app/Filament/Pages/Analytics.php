<?php

namespace App\Filament\Pages;

use App\Support\Analytics\GeoIp;
use App\Support\Analytics\Stats;
use App\Models\Visit;
use Filament\Pages\Page;

/**
 * Traffic dashboard.
 *
 * Reads raw visits rather than the daily rollup: the ranges offered here are
 * all inside the 90-day retention window, so the raw table is both available
 * and more precise. The rollup exists for periods older than that.
 */
class Analytics extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';

    // Its own group rather than ارتباطات: that group is an inbox — things that
    // arrived and need answering. Traffic is something you go and look at.
    protected static ?string $navigationGroup = 'آمار و تحلیل';

    protected static ?int $navigationSort = 0;

    protected static string $view = 'filament.pages.analytics';

    /** Section permission — see App\Support\AdminPermissions. */
    public static function canAccess(): bool
    {
        return \App\Support\AdminPermissions::allows(static::class);
    }

    /** Days back, bound to the range selector. */
    public int $range = 7;

    public const RANGES = [
        1 => 'امروز',
        7 => '۷ روز اخیر',
        30 => '۳۰ روز اخیر',
        90 => '۹۰ روز اخیر',
    ];

    public static function getNavigationLabel(): string
    {
        return 'آمار بازدید';
    }

    public function getTitle(): string
    {
        return 'آمار بازدید سایت';
    }

    /** Live visitor count as a navigation badge — the one number worth a glance. */
    public static function getNavigationBadge(): ?string
    {
        $live = Stats::liveVisitors();

        return $live > 0 ? (string) $live : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public function setRange(int $days): void
    {
        $this->range = array_key_exists($days, self::RANGES) ? $days : 7;
    }

    protected function stats(): Stats
    {
        return Stats::forDays($this->range);
    }

    /**
     * Everything the Blade view needs, assembled once.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $stats = $this->stats();
        $summary = $stats->summary();
        $previous = $stats->previousSummary();

        return [
            'range' => $this->range,
            'ranges' => self::RANGES,

            'summary' => $summary,
            'previous' => $previous,
            'change' => $this->change($summary, $previous),

            'live' => Stats::liveVisitors(),
            'avgTime' => $stats->averageTimeOnPage(),
            'bounce' => $stats->bounceRate(),

            'daily' => $stats->daily(),

            'countries' => $stats->breakdown('country'),
            'sources' => $stats->breakdown('referer_type', 10, entriesOnly: true),
            'refererHosts' => $stats->breakdown('referer_host', 8),
            'sourceNames' => $stats->sourceNames(),
            'leadSources' => $stats->leadSources(),
            'devices' => $stats->breakdown('device_type'),
            'browsers' => $stats->breakdown('browser', 8),
            'platforms' => $stats->breakdown('platform', 8),
            'pages' => $stats->breakdown('path', 12),
            'locales' => $stats->breakdown('locale'),
            'bots' => $stats->bots(10),

            'hasGeo' => GeoIp::isAvailable(),
            'geoRecords' => GeoIp::recordCount(),

            'recent' => Visit::query()
                ->latest('created_at')
                ->limit(15)
                ->get(),

            'totalRows' => Visit::count(),
        ];
    }

    /**
     * Percentage change per metric against the previous window.
     *
     * @return array<string, ?float>
     */
    protected function change(array $now, array $before): array
    {
        $out = [];

        foreach (['views', 'people', 'sessions', 'visitors'] as $key) {
            $old = $before[$key] ?? 0;
            $new = $now[$key] ?? 0;

            // No baseline means no percentage. Showing "+100%" against zero
            // reads as growth when it only means "there was nothing before".
            $out[$key] = $old > 0 ? round(($new - $old) / $old * 100, 1) : null;
        }

        return $out;
    }
}
