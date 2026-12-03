<?php

namespace App\Support\ExecutiveReport;

use App\Models\WorkReminder;

/**
 * Section «یادآوری‌ها و تعهدات». Done reminders are counted separately from
 * open ones; "missed" means the time passed and it is still open.
 */
class ReminderAnalysisService
{
    public function analyse(ReportPeriod $p): array
    {
        $today = WorkReminder::query()->with('client:id,name')
            ->whereBetween('remind_at', [$p->dayStartUtc, $p->dayEndUtc])->orderBy('remind_at')->get();
        $missed = WorkReminder::query()->with('client:id,name')->whereNull('completed_at')
            ->where('remind_at', '<', $p->dayStartUtc)->orderBy('remind_at')->get();
        $upcoming = WorkReminder::query()->with('client:id,name')->whereNull('completed_at')
            ->where('remind_at', '>', $p->dayEndUtc)->where('remind_at', '<=', $p->upcomingEndUtc())
            ->orderBy('remind_at')->get();

        return [
            'counts' => [
                'today' => $today->count(),
                'today_open' => $today->whereNull('completed_at')->count(),
                'today_done' => $today->whereNotNull('completed_at')->count(),
                'missed' => $missed->count(),
                'upcoming' => $upcoming->count(),
            ],
            'today' => $today->map(fn ($r) => $this->row($r))->all(),
            'missed' => $missed->take(15)->map(fn ($r) => $this->row($r))->all(),
            'upcoming' => $upcoming->take(15)->map(fn ($r) => $this->row($r))->all(),
        ];
    }

    protected function row(WorkReminder $r): array
    {
        return [
            'id' => $r->id,
            'title' => $r->title,
            'at' => ReportPeriod::dateTime($r->remind_at),
            'time' => ReportPeriod::time($r->remind_at),
            'done' => (bool) $r->completed_at,
            'client' => $r->client?->name,
            'client_id' => $r->client_id,
        ];
    }
}
