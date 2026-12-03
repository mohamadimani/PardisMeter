<?php

namespace App\Filament\Widgets;

use App\Models\Visit;
use App\Models\VisitDailyStat;
use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Cache;

/**
 * A celebration on the dashboard, only on a day that beats every day before it.
 *
 * Measured in human page views — views whose browser ran the analytics beacon —
 * because that is the one figure kept both on the raw rows (today) and in the
 * daily rollup (every earlier day, after the raw rows are pruned). Comparing
 * like with like is what makes "record" mean something.
 *
 * Hidden on every other day; canView() keeps it off the dashboard entirely.
 */
class RecordDay extends Widget
{
    protected static ?int $sort = -18;

    protected static string $view = 'filament.widgets.record-day';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->hasPermission('analytics') && static::record() !== null;
    }

    /** @return array{today:int, best:int, date:string}|null */
    public static function record(): ?array
    {
        $today = CarbonImmutable::today();

        // Wrapped in an array so a "no record today" answer is cached as well.
        return Cache::remember('record-day:' . $today->toDateString(), 120, function () use ($today) {
            $views = Visit::query()->humans()->where('created_at', '>=', $today)->count();

            if ($views === 0) {
                return ['record' => null];
            }

            // Earlier days: the rollup covers everything ever aggregated; the raw
            // rows cover days the nightly rollup has not reached yet.
            $rolled = (int) VisitDailyStat::query()->dimension('total')
                ->where('date', '<', $today->toDateString())
                ->max('human_views');

            $raw = (int) Visit::query()->humans()
                ->where('created_at', '<', $today)
                ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
                ->groupBy('d')
                ->orderByDesc('c')
                ->value('c');

            $best = max($rolled, $raw);

            // With no history at all every day would be a "record".
            return ['record' => $best > 0 && $views > $best
                ? ['today' => $views, 'best' => $best, 'date' => $today->toDateString()]
                : null];
        })['record'];
    }

    protected function getViewData(): array
    {
        $number = new \NumberFormatter('fa', \NumberFormatter::DECIMAL);
        $record = static::record();

        return [
            'today' => $number->format($record['today'] ?? 0),
            'best' => $number->format($record['best'] ?? 0),
            'date' => $record['date'] ?? '',
        ];
    }
}
