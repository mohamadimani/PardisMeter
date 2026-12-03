<?php

namespace App\Support\ExecutiveReport;

use App\Models\WorkTask;

/**
 * Section «وضعیت کلی امروز»: today's tasks counted from the database.
 *
 *  - today: tasks due today (Tehran day), whatever their status
 *  - done today: tasks completed today (completed_at), even if due earlier
 *  - overdue: open tasks due before today
 *  - high priority: open tasks marked high or urgent
 */
class TaskAnalysisService
{
    public const OPEN = ['todo', 'doing'];
    public const PRIORITY_LABELS = ['urgent' => 'فوری', 'high' => 'زیاد', 'normal' => 'معمولی', 'low' => 'کم'];
    public const PRIORITY_RANK = ['urgent' => 0, 'high' => 1, 'normal' => 2, 'low' => 3];

    public function analyse(ReportPeriod $p): array
    {
        $dueToday = WorkTask::query()->with(['project:id,title', 'client:id,name'])
            ->whereBetween('due_at', [$p->dayStartUtc, $p->dayEndUtc])->get();
        $overdue = WorkTask::query()->with(['project:id,title', 'client:id,name'])
            ->whereIn('status', self::OPEN)->where('due_at', '<', $p->dayStartUtc)->orderBy('due_at')->get();
        $openHigh = WorkTask::query()->whereIn('status', self::OPEN)->whereIn('priority', ['urgent', 'high'])->count();
        $noDueDate = WorkTask::query()->whereIn('status', self::OPEN)->whereNull('due_at')->count();

        return [
            'counts' => [
                'today_total' => $dueToday->count(),
                'today_done' => WorkTask::query()->where('status', 'done')->whereBetween('completed_at', [$p->dayStartUtc, $p->dayEndUtc])->count(),
                'today_doing' => $dueToday->where('status', 'doing')->count(),
                'today_todo' => $dueToday->where('status', 'todo')->count(),
                'overdue' => $overdue->count(),
                'high_priority_open' => $openHigh,
                'open_without_due_date' => $noDueDate,
            ],
            'today' => $dueToday->whereIn('status', self::OPEN)
                ->sortBy(fn (WorkTask $t) => [self::PRIORITY_RANK[$t->priority] ?? 9, $t->due_at?->timestamp])
                ->values()->map(fn (WorkTask $t) => $this->row($t))->all(),
            'overdue' => $overdue->take(15)->map(fn (WorkTask $t) => $this->row($t) + [
                'days_late' => max(1, -$p->daysUntil($t->due_at->copy()->setTimezone($p->now->timezone)->toDateString())),
            ])->all(),
        ];
    }

    protected function row(WorkTask $t): array
    {
        return [
            'id' => $t->id,
            'title' => $t->title,
            'status' => $t->status,
            'priority' => $t->priority,
            'priority_label' => self::PRIORITY_LABELS[$t->priority] ?? $t->priority,
            'due' => ReportPeriod::dateTime($t->due_at),
            'time' => ReportPeriod::time($t->due_at),
            'project' => $t->project?->title,
            'client' => $t->client?->name,
        ];
    }
}
