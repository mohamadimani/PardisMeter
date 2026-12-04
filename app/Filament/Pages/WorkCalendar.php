<?php

namespace App\Filament\Pages;

use App\Models\WorkProject;
use App\Models\WorkReminder;
use App\Models\WorkTask;
use App\Support\AdminPermissions;
use App\Support\JalaliDate;
use App\Support\LocalizedDate;
use Carbon\Carbon;
use Filament\Pages\Page;

class WorkCalendar extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationGroup = 'پروژه‌ها و پیگیری';
    protected static ?int $navigationSort = 6;
    protected static string $view = 'filament.pages.work-calendar';

    public string $month;

    public function mount(): void
    {
        $jalali = JalaliDate::convert(now(LocalizedDate::displayTimezone()));
        $this->month = sprintf('%04d-%02d', $jalali['year'], $jalali['month']);
    }

    public static function getNavigationLabel(): string { return 'تقویم کاری'; }
    public function getTitle(): string { return 'تقویم کاری'; }
    public static function canAccess(): bool { return AdminPermissions::allows(static::class); }

    public function previousMonth(): void
    {
        $this->shiftMonth(-1);
    }

    public function nextMonth(): void
    {
        $this->shiftMonth(1);
    }

    public function thisMonth(): void
    {
        $jalali = JalaliDate::convert(now(LocalizedDate::displayTimezone()));
        $this->month = sprintf('%04d-%02d', $jalali['year'], $jalali['month']);
    }

    protected function shiftMonth(int $offset): void
    {
        if (! preg_match('/^(\\d{4})-(\\d{2})$/', $this->month, $matches)) {
            $jalali = JalaliDate::convert(now(LocalizedDate::displayTimezone()));
            $year = $jalali['year'];
            $month = $jalali['month'];
        } else {
            $year = (int) $matches[1];
            $month = (int) $matches[2];
        }

        $month += $offset;
        if ($month < 1) { $year--; $month = 12; }
        if ($month > 12) { $year++; $month = 1; }

        $this->month = sprintf('%04d-%02d', $year, $month);
    }

    protected function getViewData(): array
    {
        [$jalaliYear, $jalaliMonth] = array_map('intval', explode('-', $this->month));
        $first = JalaliDate::toGregorian($jalaliYear, $jalaliMonth, 1);
        $nextYear = $jalaliMonth === 12 ? $jalaliYear + 1 : $jalaliYear;
        $nextMonth = $jalaliMonth === 12 ? 1 : $jalaliMonth + 1;
        $last = JalaliDate::toGregorian($nextYear, $nextMonth, 1)->subDay();
        $start = $first->copy()->startOfWeek(Carbon::SATURDAY);
        $end = $last->copy()->endOfWeek(Carbon::FRIDAY);

        // Timestamps are stored in UTC; a calendar cell is a Tehran day. Query
        // the grid's Tehran days in UTC and file each item under its Tehran
        // date, or a 01:00 reminder lands on the previous day's cell.
        $tz = LocalizedDate::displayTimezone();
        $from = Carbon::parse($start->toDateString(), $tz)->startOfDay()->utc();
        $to = Carbon::parse($end->toDateString(), $tz)->endOfDay()->utc();
        $localDay = fn ($instant) => $instant->copy()->setTimezone($tz)->toDateString();

        // One flat, time-sorted list of events per Tehran day: the view shows
        // the first three and puts the rest behind "+N", so a busy day keeps
        // the grid's shape instead of stretching its whole row.
        $time = fn ($instant) => $instant->copy()->setTimezone($tz)->format('H:i');
        $events = collect()
            ->concat(WorkTask::query()->whereNotNull('due_at')->whereBetween('due_at', [$from, $to])->get()
                ->map(fn (WorkTask $t) => ['day' => $localDay($t->due_at), 'type' => 'task', 'label' => 'وظیفه', 'title' => $t->title,
                    'time' => $time($t->due_at), 'done' => in_array($t->status, ['done', 'cancelled'], true),
                    'url' => \App\Filament\Resources\WorkTaskResource::getUrl('edit', ['record' => $t])]))
            ->concat(WorkReminder::query()->whereBetween('remind_at', [$from, $to])->get()
                ->map(fn (WorkReminder $r) => ['day' => $localDay($r->remind_at), 'type' => 'reminder', 'label' => 'یادآوری', 'title' => $r->title,
                    'time' => $time($r->remind_at), 'done' => (bool) $r->completed_at,
                    'url' => \App\Filament\Resources\WorkReminderResource::getUrl('edit', ['record' => $r])]))
            ->concat(WorkProject::query()->whereNotNull('due_date')->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])->get()
                ->map(fn (WorkProject $p) => ['day' => $p->due_date->toDateString(), 'type' => 'project', 'label' => 'تحویل پروژه', 'title' => $p->title,
                    'time' => null, 'done' => in_array($p->status, ['completed', 'cancelled'], true),
                    'url' => \App\Filament\Resources\WorkProjectResource::getUrl('edit', ['record' => $p])]))
            ->sortBy(fn ($e) => [$e['done'] ? 1 : 0, $e['time'] ?? '00:00'])
            ->groupBy('day');

        $todayKey = now($tz)->toDateString();
        $days = [];
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $key = $day->toDateString();
            $jalaliDay = JalaliDate::convert($day);
            $days[] = [
                'key' => $key,
                'isToday' => $key === $todayKey,
                'isFriday' => $day->dayOfWeek === Carbon::FRIDAY,
                'jalaliDate' => JalaliDate::format($day, true),
                'jalaliDay' => JalaliDate::persianDigits((string) $jalaliDay['day']),
                'inMonth' => $jalaliDay['year'] === $jalaliYear && $jalaliDay['month'] === $jalaliMonth,
                'events' => $events->get($key, collect())->values()->all(),
            ];
        }

        $inMonth = collect($days)->where('inMonth', true)->flatMap(fn ($d) => $d['events']);

        return [
            'days' => $days,
            'monthTitle' => JalaliDate::monthTitle($first),
            'counts' => [
                'task' => $inMonth->where('type', 'task')->count(),
                'reminder' => $inMonth->where('type', 'reminder')->count(),
                'project' => $inMonth->where('type', 'project')->count(),
            ],
        ];
    }
}
