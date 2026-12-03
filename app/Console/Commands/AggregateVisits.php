<?php

namespace App\Console\Commands;

use App\Models\Visit;
use App\Models\VisitDailyStat;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Rolls raw page views up into per-day totals.
 *
 * This is what lets the raw table be pruned at 90 days without losing the
 * history: the rollup is small enough to keep for ever. Run daily.
 *
 * Idempotent — re-running for a day overwrites that day's rows rather than
 * adding to them, so a missed night can be caught up safely.
 */
class AggregateVisits extends Command
{
    protected $signature = 'analytics:aggregate
                            {--days=2 : How many days back to (re)build}
                            {--date= : Rebuild one specific day (Y-m-d)}';

    protected $description = 'ساخت خلاصه‌ی روزانه‌ی آمار بازدید';

    public function handle(): int
    {
        $dates = $this->option('date')
            ? [CarbonImmutable::parse($this->option('date'))->startOfDay()]
            : $this->recentDays((int) $this->option('days'));

        foreach ($dates as $date) {
            $written = $this->aggregateDay($date);
            $this->line('  ' . $date->toDateString() . ' → ' . $written . ' ردیف');
        }

        $this->info('انجام شد.');

        return self::SUCCESS;
    }

    /** @return array<int, CarbonImmutable> */
    protected function recentDays(int $days): array
    {
        // Today included, because a partial day is still worth showing; it gets
        // rewritten on the next run.
        return collect(range(0, max(0, $days - 1)))
            ->map(fn (int $back) => CarbonImmutable::today()->subDays($back))
            ->all();
    }

    protected function aggregateDay(CarbonImmutable $date): int
    {
        $from = $date->startOfDay();
        $to = $date->endOfDay();

        $rows = [];

        // ── Day total ────────────────────────────────────────────────────
        $totals = Visit::query()
            ->betweenRange($from, $to)
            ->selectRaw('COUNT(*) as views')
            ->selectRaw('COUNT(DISTINCT visitor_key) as visitors')
            ->selectRaw('COUNT(DISTINCT session_key) as sessions')
            ->selectRaw('SUM(is_bot) as bot_views')
            ->selectRaw('SUM(is_human_verified) as human_views')
            ->first();

        $rows[] = [
            'dimension' => 'total',
            'value' => '',
            'views' => (int) $totals->views,
            'visitors' => (int) $totals->visitors,
            'sessions' => (int) $totals->sessions,
            'bot_views' => (int) $totals->bot_views,
            'human_views' => (int) $totals->human_views,
        ];

        // ── Per-dimension breakdowns ─────────────────────────────────────
        // Bots are excluded from these: a breakdown of crawler traffic by
        // country is noise, and their volume would swamp the real numbers.
        foreach (['country', 'referer_type', 'device_type', 'browser', 'locale', 'path'] as $dimension) {
            $query = Visit::query()
                ->betweenRange($from, $to)
                ->notBots()
                ->whereNotNull($dimension)
                ->where($dimension, '!=', '')
                ->groupBy($dimension)
                ->selectRaw("{$dimension} as value")
                ->selectRaw('COUNT(*) as views')
                ->selectRaw('COUNT(DISTINCT visitor_key) as visitors')
                ->selectRaw('COUNT(DISTINCT session_key) as sessions')
                ->selectRaw('SUM(is_human_verified) as human_views');

            // Paths are unbounded; keeping the whole tail would defeat the point
            // of a compact rollup.
            if ($dimension === 'path') {
                $query->orderByDesc('views')->limit(50);
            }

            foreach ($query->get() as $row) {
                $rows[] = [
                    'dimension' => $dimension,
                    'value' => mb_substr((string) $row->value, 0, 255),
                    'views' => (int) $row->views,
                    'visitors' => (int) $row->visitors,
                    'sessions' => (int) $row->sessions,
                    'bot_views' => 0,
                    'human_views' => (int) $row->human_views,
                ];
            }
        }

        // Replace the day wholesale: an upsert alone would leave behind rows for
        // values that no longer appear (a country that turned out to be a
        // misread IP, say).
        DB::transaction(function () use ($date, $rows) {
            VisitDailyStat::where('date', $date->toDateString())->delete();

            foreach (array_chunk($rows, 200) as $chunk) {
                VisitDailyStat::insert(array_map(fn (array $row) => [
                    ...$row,
                    'date' => $date->toDateString(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $chunk));
            }
        });

        return count($rows);
    }
}
