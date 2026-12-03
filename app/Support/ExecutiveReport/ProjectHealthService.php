<?php

namespace App\Support\ExecutiveReport;

use App\Models\WorkProject;

/**
 * Section «وضعیت پروژه‌ها»: every open project with its numbers and flags.
 *
 *  - delayed: due date passed and the project is not completed/cancelled
 *  - due soon: due within the report's upcoming window
 *  - needs attention: delayed, or due soon with work still left, or on hold
 *
 * Progress is reported only when there is something behind it (a non-zero
 * percentage or tasks to count); otherwise it is null, never a guess.
 */
class ProjectHealthService
{
    public const CLOSED = ['completed', 'cancelled'];
    public const STATUS_LABELS = ['planning' => 'در برنامه', 'active' => 'در حال انجام', 'on_hold' => 'متوقف', 'completed' => 'تکمیل‌شده', 'cancelled' => 'لغوشده'];

    public function analyse(ReportPeriod $p): array
    {
        $projects = WorkProject::query()->with('client:id,name')
            ->whereNotIn('status', self::CLOSED)
            ->withCount([
                'tasks as tasks_done' => fn ($q) => $q->where('status', 'done'),
                'tasks as tasks_open' => fn ($q) => $q->whereIn('status', TaskAnalysisService::OPEN),
            ])
            ->withSum(['transactions as received_total' => fn ($q) => $q->where('type', 'income')->where('status', 'paid')], 'amount')
            ->orderByRaw('due_date is null')->orderBy('due_date')->get();

        $rows = $projects->map(function (WorkProject $project) use ($p) {
            $dueIn = $project->due_date ? $p->daysUntil($project->due_date->toDateString()) : null;
            $delayed = $dueIn !== null && $dueIn < 0;
            $dueSoon = $dueIn !== null && $dueIn >= 0 && $dueIn <= $p->upcomingDays;
            $hasProgressData = (int) $project->progress > 0 || ($project->tasks_done + $project->tasks_open) > 0;
            $received = (int) $project->received_total;

            $reasons = [];
            if ($delayed) $reasons[] = abs($dueIn) . ' روز از موعد تحویل گذشته';
            if ($dueSoon) $reasons[] = $dueIn === 0 ? 'موعد تحویل امروز است' : $dueIn . ' روز تا موعد تحویل';
            if ($dueSoon && $project->tasks_open > 0) $reasons[] = $project->tasks_open . ' وظیفه‌ی باز دارد';
            if ($project->status === 'on_hold') $reasons[] = 'متوقف است';

            return [
                'id' => $project->id,
                'title' => $project->title,
                'client' => $project->client?->name,
                'client_id' => $project->client_id,
                'status' => $project->status,
                'status_label' => self::STATUS_LABELS[$project->status] ?? $project->status,
                'start' => ReportPeriod::date($project->start_date),
                'due' => ReportPeriod::date($project->due_date),
                'due_in_days' => $dueIn,
                'progress' => $hasProgressData ? (int) $project->progress : null,
                'tasks_done' => (int) $project->tasks_done,
                'tasks_open' => (int) $project->tasks_open,
                'budget' => $project->budget,
                'received' => $received,
                'remaining' => $project->budget === null ? null : max(0, (int) $project->budget - $received),
                'delayed' => $delayed,
                'due_soon' => $dueSoon,
                'needs_attention' => $delayed || ($dueSoon && $project->tasks_open > 0) || $project->status === 'on_hold',
                'reasons' => $reasons,
            ];
        });

        return [
            'counts' => [
                'active' => $rows->count(),
                'delayed' => $rows->where('delayed', true)->count(),
                'due_soon' => $rows->where('due_soon', true)->count(),
                'needs_attention' => $rows->where('needs_attention', true)->count(),
                'without_due_date' => $rows->whereNull('due')->count(),
            ],
            'projects' => $rows->values()->all(),
        ];
    }
}
