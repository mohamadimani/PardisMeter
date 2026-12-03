<?php

namespace App\Console\Commands;

use App\Models\Visit;
use App\Models\VisitDailyStat;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Deletes raw page views older than the retention window.
 *
 * The daily rollup is never touched — that is the whole point of having one.
 * Refuses to delete a day the aggregator has not summarised yet, so a missed
 * cron run cannot quietly destroy history that was never recorded anywhere else.
 */
class PruneVisits extends Command
{
    protected $signature = 'analytics:prune
                            {--days=90 : Keep raw rows newer than this many days}
                            {--force : Delete even if the rollup for those days is missing}';

    protected $description = 'حذف ردیف‌های خام قدیمی آمار بازدید';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = CarbonImmutable::today()->subDays($days);

        $doomed = Visit::where('created_at', '<', $cutoff);
        $count = (clone $doomed)->count();

        if ($count === 0) {
            $this->info('چیزی برای حذف نیست.');

            return self::SUCCESS;
        }

        // Which of the affected days have no rollup? Deleting those would lose
        // them outright.
        $affectedDays = (clone $doomed)
            ->selectRaw('DATE(created_at) as d')
            ->distinct()
            ->pluck('d');

        $summarised = VisitDailyStat::whereIn('date', $affectedDays)
            ->dimension('total')
            ->pluck('date')
            ->map(fn ($d) => $d->toDateString())
            ->all();

        $missing = $affectedDays->reject(fn ($d) => in_array($d, $summarised, true))->values();

        if ($missing->isNotEmpty() && ! $this->option('force')) {
            $this->error('این روزها هنوز خلاصه نشده‌اند و حذف نمی‌شوند:');
            $this->line('  ' . $missing->take(10)->implode(', ') . ($missing->count() > 10 ? ' …' : ''));
            $this->newLine();
            $this->line('اول این را بزنید:  php artisan analytics:aggregate --days=' . ($days + 7));
            $this->line('یا برای حذف به هر حال:  php artisan analytics:prune --force');

            return self::FAILURE;
        }

        // Chunked: a single DELETE over months of rows can hold a lock long
        // enough to stall live traffic on shared hosting.
        $deleted = 0;
        do {
            $batch = Visit::where('created_at', '<', $cutoff)->limit(1000)->delete();
            $deleted += $batch;
        } while ($batch > 0);

        $this->info(number_format($deleted) . ' ردیف قدیمی‌تر از ' . $cutoff->toDateString() . ' حذف شد.');
        $this->line('خلاصه‌ی روزانه دست‌نخورده باقی ماند (' . number_format(VisitDailyStat::count()) . ' ردیف).');

        return self::SUCCESS;
    }
}
