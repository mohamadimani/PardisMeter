<?php

namespace App\Filament\Pages;

use App\Filament\Resources\ClientResource;
use App\Filament\Resources\WorkProjectResource;
use App\Filament\Resources\WorkReminderResource;
use App\Filament\Resources\WorkTaskResource;
use App\Filament\Resources\WorkTransactionResource;
use App\Models\WorkProject;
use App\Models\WorkReminder;
use App\Models\WorkTask;
use App\Models\WorkTransaction;
use App\Support\AdminPermissions;
use App\Support\JalaliDate;
use App\Support\LocalizedDate;
use Filament\Pages\Page;

class WorkManagerDashboard extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';
    protected static ?string $navigationGroup = 'پروژه‌ها و پیگیری';
    protected static ?int $navigationSort = 0;
    protected static string $view = 'filament.pages.work-manager-dashboard';

    public static function getNavigationLabel(): string { return 'نمای کلی کارها'; }
    public function getTitle(): string { return 'مرکز پروژه‌ها و پیگیری'; }
    public static function canAccess(): bool { return AdminPermissions::allows(static::class); }

    protected function getViewData(): array
    {
        // "Today" and "this month" are Tehran's day and the Jalali month, not
        // the UTC day and the Gregorian month (see App\Support\JalaliDate).
        [$dayStart, $dayEnd] = JalaliDate::todayBounds();
        [$monthStart, $monthEnd] = JalaliDate::currentMonthRange();
        $tz = LocalizedDate::displayTimezone();
        $todayLocal = now($tz)->toDateString();
        $open = ['todo', 'doing'];

        $monthIncome = (int) WorkTransaction::query()->where('type', 'income')->where('status', 'paid')->whereBetween('transaction_date', [$monthStart, $monthEnd])->sum('amount');
        $monthExpenses = (int) WorkTransaction::query()->where('type', 'expense')->where('status', 'paid')->whereBetween('transaction_date', [$monthStart, $monthEnd])->sum('amount');

        $hour = (int) now($tz)->format('G');

        return [
            'greeting' => $hour < 12 ? 'صبح بخیر' : ($hour < 17 ? 'روز بخیر' : 'عصر بخیر'),
            'todayLabel' => LocalizedDate::format(now($tz), 'fa', 'EEEE d MMMM y', $tz),
            'monthLabel' => JalaliDate::monthTitle(now($tz)),

            'todayTasks' => WorkTask::query()->with(['project:id,title', 'client:id,name'])->whereIn('status', $open)
                ->whereBetween('due_at', [$dayStart, $dayEnd])
                ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")->orderBy('due_at')->get(),
            'overdueTasksCount' => WorkTask::query()->whereIn('status', $open)->where('due_at', '<', $dayStart)->count(),
            'overdueTasks' => WorkTask::query()->with(['project:id,title', 'client:id,name'])->whereIn('status', $open)->where('due_at', '<', $dayStart)->orderBy('due_at')->limit(8)->get(),
            'upcomingReminders' => WorkReminder::query()->with('client:id,name')->whereNull('completed_at')
                ->where('remind_at', '<=', now()->addDays(7))->orderBy('remind_at')->limit(8)->get(),
            'activeProjectsCount' => WorkProject::query()->whereIn('status', ['planning', 'active', 'on_hold'])->count(),
            'activeProjects' => WorkProject::query()->with('client:id,name')->whereIn('status', ['planning', 'active', 'on_hold'])
                ->orderByRaw('due_date is null')->orderBy('due_date')->limit(6)->get(),
            'delayedProjects' => WorkProject::query()->with('client:id,name')->whereNotIn('status', ['completed', 'cancelled'])
                ->whereNotNull('due_date')->whereDate('due_date', '<', $todayLocal)->orderBy('due_date')->limit(6)->get(),
            // Contract balances + pending income outside contracts (App\Support\Receivables).
            'pendingReceivables' => \App\Support\Receivables::total(),
            'monthIncome' => $monthIncome,
            'monthExpenses' => $monthExpenses,
            'monthNet' => $monthIncome - $monthExpenses,

            'urls' => [
                'tasks' => WorkTaskResource::getUrl(),
                'newTask' => WorkTaskResource::getUrl('create'),
                'projects' => WorkProjectResource::getUrl(),
                'reminders' => WorkReminderResource::getUrl(),
                'newReminder' => WorkReminderResource::getUrl('create'),
                'newClient' => ClientResource::getUrl('create'),
                'transactions' => WorkTransactionResource::getUrl(),
                'reports' => WorkReports::getUrl(),
                'chat' => AssistantChat::getUrl(),
            ],
            'taskEdit' => fn (WorkTask $t) => WorkTaskResource::getUrl('edit', ['record' => $t]),
            'reminderEdit' => fn (WorkReminder $r) => WorkReminderResource::getUrl('edit', ['record' => $r]),
            'projectEdit' => fn (WorkProject $p) => WorkProjectResource::getUrl('edit', ['record' => $p]),
        ];
    }
}
