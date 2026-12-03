<?php

namespace App\Support\ExecutiveReport;

use App\Models\DailyReport;
use App\Models\WorkTask;
use App\Models\WorkTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * The morning report: collects every section from the database, stores one
 * snapshot per Tehran day, and serves it to the page, the chat and (phase 2)
 * the AI analysis.
 *
 *   Database → section services → snapshot (this class) → daily_reports
 *            → page «گزارش صبحگاهی» + assistant context
 *
 * Read-only: nothing here writes business data.
 */
class MorningReportService
{
    public function __construct(
        protected TaskAnalysisService $tasks,
        protected ProjectHealthService $projects,
        protected FinancialSummaryService $finance,
        protected ReminderAnalysisService $reminders,
        protected CustomerFollowupService $customers,
        protected DailyPriorityService $priorities,
    ) {}

    /** The table may not exist yet: code reaches the host before migrations run. */
    public static function available(): bool
    {
        return Schema::hasTable('daily_reports');
    }

    /** Computes the snapshot. Pure read; stores nothing. */
    public function build(?ReportPeriod $period = null): array
    {
        $p = $period ?? new ReportPeriod();

        $tasks = $this->tasks->analyse($p);
        $projects = $this->projects->analyse($p);
        $finance = $this->finance->analyse($p);
        $reminders = $this->reminders->analyse($p);
        $customers = $this->customers->analyse($finance, $projects, $reminders, $p);
        $priorities = $this->priorities->rank($tasks, $projects, $finance, $reminders);

        return [
            'version' => 1,
            'meta' => $p->meta(),
            'cards' => [
                'tasks_today' => $tasks['counts']['today_total'],
                'projects_attention' => $projects['counts']['needs_attention'],
                'customers_followup' => $customers['counts']['total'],
                'payments_overdue' => count($finance['receivable']['overdue']) + count($finance['payable']['overdue']),
            ],
            'tasks' => $tasks,
            'projects' => $projects,
            'finance' => $finance,
            'reminders' => $reminders,
            'customers' => $customers,
            'priorities' => $priorities,
            'data_gaps' => $this->dataGaps($tasks, $projects),
        ];
    }

    /**
     * Today's stored report, created on first request. $force rebuilds it
     * from current data («به‌روزرسانی گزارش»). A lock keeps the scheduler and
     * a page load from building the same day twice at once.
     */
    public function forToday(?int $userId = null, bool $force = false, ?Carbon $now = null): DailyReport
    {
        $period = new ReportPeriod($now);

        if (! $force && ($existing = $this->find($period->today))) {
            return $existing;
        }

        return Cache::lock('morning-report:' . $period->today, 60)->block(15, function () use ($period, $userId, $force) {
            if (! $force && ($existing = $this->find($period->today))) {
                return $existing; // built by someone else while we waited
            }

            $report = $this->find($period->today) ?? new DailyReport(['report_date' => $period->today]);
            // New numbers make the old analysis stale; AIExecutiveAnalysisService
            // writes a fresh one (the command right away, the page on load).
            $report->fill([
                'data' => $this->build($period),
                'ai_analysis' => null,
                'ai_status' => \App\Support\Ai\AiClient::configured() ? 'pending' : 'skipped',
                'generated_at' => now(),
                'generated_by' => $userId,
            ])->save();

            return $report;
        });
    }

    public function find(string $date): ?DailyReport
    {
        return DailyReport::query()->whereDate('report_date', $date)->first();
    }

    /** Recent reports for the "previous days" menu. */
    public function history(int $limit = 30)
    {
        return DailyReport::query()->orderByDesc('report_date')->limit($limit)->get(['id', 'report_date', 'generated_at']);
    }

    /** What the data cannot tell, stated instead of guessed. */
    protected function dataGaps(array $tasks, array $projects): array
    {
        $gaps = \App\Models\Client::followupTracking() ? [] : ['تاریخ آخرین تماس با مشتری‌ها هنوز در سامانه ثبت نمی‌شود (مایگریشن پیگیری‌ها اجرا نشده)؛ پیگیری مشتری‌ها فقط از روی پرداخت‌ها، پروژه‌ها و یادآوری‌ها تشخیص داده شده است.'];

        if ($n = $tasks['counts']['open_without_due_date']) {
            $gaps[] = $n . ' وظیفه‌ی باز موعد انجام ندارد و در برنامه‌ی روزانه دیده نمی‌شود.';
        }
        if ($n = $projects['counts']['without_due_date']) {
            $gaps[] = $n . ' پروژه‌ی فعال موعد تحویل ندارد؛ تأخیر آن‌ها قابل تشخیص نیست.';
        }
        if ($n = WorkTransaction::query()->where('status', 'pending')->whereNull('work_project_id')->whereNull('client_id')->count()) {
            $gaps[] = $n . ' تراکنش در انتظار به هیچ مشتری یا پروژه‌ای وصل نیست.';
        }
        if (WorkTask::query()->count() === 0) {
            $gaps[] = 'هنوز هیچ وظیفه‌ای ثبت نشده است.';
        }

        return $gaps;
    }
}
