<?php

namespace App\Filament\Pages;

use App\Filament\Resources\WorkTransactionResource;
use App\Models\WorkTransaction;
use App\Support\AdminPermissions;
use App\Support\JalaliDate;
use App\Support\LocalizedDate;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;

class WorkReports extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationGroup = 'گزارش‌ها';
    protected static ?int $navigationSort = 7;
    protected static string $view = 'filament.pages.work-reports';

    /** The range as Jalali text ("۱۴۰۵/۰۸/۰۱"), edited with the Jalali picker. */
    public string $from = '';
    public string $to = '';

    /** Bumped by the quick-range buttons so the pickers re-read the new dates. */
    public int $rangeVersion = 0;

    /** this_month | last_month | three_months | this_year | custom */
    public string $preset = 'this_month';

    public static function getNavigationLabel(): string { return 'گزارش عملیات داخلی'; }
    public function getTitle(): string { return 'گزارش مالی'; }
    public static function canAccess(): bool { return AdminPermissions::allows(static::class); }

    public function mount(): void
    {
        $this->setPreset('this_month');
    }

    public function setPreset(string $preset): void
    {
        $tz = LocalizedDate::displayTimezone();
        $today = now($tz);
        $j = JalaliDate::convert($today);
        $monthStart = fn (int $y, int $m) => JalaliDate::toGregorian($y, $m, 1);
        $back = function (int $months) use ($j, $monthStart) {
            $m = $j['month'] - $months;
            $y = $j['year'];
            while ($m < 1) { $m += 12; $y--; }

            return $monthStart($y, $m);
        };

        [$from, $to] = match ($preset) {
            'last_month' => [$back(1), $monthStart($j['year'], $j['month'])->subDay()],
            'three_months' => [$back(2), $today],
            'this_year' => [$monthStart($j['year'], 1), $today],
            default => [$monthStart($j['year'], $j['month']), $today],
        };

        $this->preset = $preset;
        $this->from = LocalizedDate::toJalali($from);
        $this->to = LocalizedDate::toJalali($to);
        $this->rangeVersion++;
    }

    public function applyFilters(): void
    {
        $this->preset = 'custom';
        $this->validate([
            'from' => ['required', fn ($a, $v, $fail) => LocalizedDate::fromJalali($v) ? null : $fail('تاریخ شروع معتبر نیست.')],
            'to' => ['required', fn ($a, $v, $fail) => LocalizedDate::fromJalali($v) ? null : $fail('تاریخ پایان معتبر نیست.')],
        ], ['from.required' => 'تاریخ شروع را وارد کن.', 'to.required' => 'تاریخ پایان را وارد کن.']);
    }

    protected function getViewData(): array
    {
        $start = LocalizedDate::fromJalali($this->from) ?? JalaliDate::currentMonthRange()[0];
        $end = LocalizedDate::fromJalali($this->to) ?? now(LocalizedDate::displayTimezone())->toDateString();
        if ($end < $start) {
            [$start, $end] = [$end, $start];
        }

        $inRange = fn () => WorkTransaction::query()->whereDate('transaction_date', '>=', $start)->whereDate('transaction_date', '<=', $end);
        $income = (int) $inRange()->where('type', 'income')->where('status', 'paid')->sum('amount');
        $expenses = (int) $inRange()->where('type', 'expense')->where('status', 'paid')->sum('amount');

        // Six Jalali months ending with the current one, for the bar chart.
        $j = JalaliDate::convert(now(LocalizedDate::displayTimezone()));
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = $j['month'] - $i;
            $y = $j['year'];
            while ($m < 1) { $m += 12; $y--; }
            $first = JalaliDate::toGregorian($y, $m, 1);
            $next = $m === 12 ? JalaliDate::toGregorian($y + 1, 1, 1) : JalaliDate::toGregorian($y, $m + 1, 1);
            $rows = WorkTransaction::query()->where('status', 'paid')
                ->whereDate('transaction_date', '>=', $first->toDateString())->whereDate('transaction_date', '<', $next->toDateString())
                ->selectRaw('type, SUM(amount) as total')->groupBy('type')->pluck('total', 'type');
            $months[] = [
                'label' => JalaliDate::monthTitle($first),
                'income' => (int) ($rows['income'] ?? 0),
                'expenses' => (int) ($rows['expense'] ?? 0),
            ];
        }
        $chartMax = max(1, ...array_map(fn ($m) => max($m['income'], $m['expenses']), $months));

        $topClients = $inRange()->where('type', 'income')->where('status', 'paid')->whereNotNull('client_id')
            ->with('client:id,name')->selectRaw('client_id, SUM(amount) as total')->groupBy('client_id')
            ->orderByDesc('total')->limit(5)->get();

        return [
            'rangeLabel' => LocalizedDate::toJalali(Carbon::parse($start)) . ' تا ' . LocalizedDate::toJalali(Carbon::parse($end)),
            'income' => $income,
            'expenses' => $expenses,
            'net' => $income - $expenses,
            // What clients owe now (contract balances + pending income outside contracts), not just pending transactions.
            'receivables' => \App\Support\Receivables::summary(),
            'pendingExpenses' => (int) WorkTransaction::query()->where('type', 'expense')->where('status', 'pending')->sum('amount'),
            'transactions' => $inRange()->with(['client:id,name', 'project:id,title'])->latest('transaction_date')->latest('id')->limit(50)->get(),
            'months' => $months,
            'chartMax' => $chartMax,
            'topClients' => $topClients,
            'transactionUrl' => WorkTransactionResource::getUrl(),
            'newTransactionUrl' => WorkTransactionResource::getUrl('create'),
            'editUrl' => fn (WorkTransaction $t) => WorkTransactionResource::getUrl('edit', ['record' => $t]),
        ];
    }
}
