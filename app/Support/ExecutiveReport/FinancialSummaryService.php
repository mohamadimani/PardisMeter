<?php

namespace App\Support\ExecutiveReport;

use App\Models\WorkProject;
use App\Models\WorkTransaction;

/**
 * Section «وضعیت مالی». Every sum is done here, in SQL; the AI only reads the
 * results.
 *
 *  - income/expense: paid transactions, by transaction_date (Tehran date)
 *  - receivable / payable: pending income / expense
 *  - a pending transaction's date is its due date (owner's decision,
 *    2026-11-12): before today = overdue, within the window = upcoming
 *  - contracts with a balance: open projects whose budget is above what
 *    their paid income transactions add up to
 */
class FinancialSummaryService
{
    public function analyse(ReportPeriod $p): array
    {
        $sum = fn (string $type, string $status, string $from, string $to) => (int) WorkTransaction::query()
            ->where('type', $type)->where('status', $status)
            ->whereDate('transaction_date', '>=', $from)->whereDate('transaction_date', '<=', $to)
            ->sum('amount');

        $pending = fn (string $type) => WorkTransaction::query()->with(['client:id,name', 'project:id,title'])
            ->where('type', $type)->where('status', 'pending')->orderBy('transaction_date')->get();

        $receivables = $pending('income');
        $payables = $pending('expense');
        $isOverdue = fn (WorkTransaction $t) => $t->transaction_date && $t->transaction_date->toDateString() < $p->today;
        $isUpcoming = fn (WorkTransaction $t) => $t->transaction_date
            && $t->transaction_date->toDateString() >= $p->today
            && $t->transaction_date->toDateString() <= $p->upcomingEndDate();

        $contracts = WorkProject::query()->with('client:id,name')
            ->where('status', '!=', 'cancelled')->whereNotNull('budget')->where('budget', '>', 0)
            ->withSum(['transactions as received_total' => fn ($q) => $q->where('type', 'income')->where('status', 'paid')], 'amount')
            ->get()
            ->map(fn (WorkProject $project) => [
                'id' => $project->id,
                'title' => $project->title,
                'client' => $project->client?->name,
                'budget' => (int) $project->budget,
                'received' => (int) $project->received_total,
                'remaining' => (int) $project->budget - (int) $project->received_total,
            ])
            ->filter(fn ($row) => $row['remaining'] > 0)
            ->sortByDesc('remaining')->values();

        return [
            'today' => [
                'income' => $sum('income', 'paid', $p->today, $p->today),
                'expense' => $sum('expense', 'paid', $p->today, $p->today),
            ],
            'week' => [
                'income' => $sum('income', 'paid', $p->weekStart, $p->weekEnd),
                'expense' => $sum('expense', 'paid', $p->weekStart, $p->weekEnd),
                'transactions' => WorkTransaction::query()
                    ->whereDate('transaction_date', '>=', $p->weekStart)->whereDate('transaction_date', '<=', $p->weekEnd)->count(),
            ],
            'receivable' => [
                'total' => (int) $receivables->sum('amount'),
                'overdue_total' => (int) $receivables->filter($isOverdue)->sum('amount'),
                'overdue' => $receivables->filter($isOverdue)->values()->map(fn ($t) => $this->row($t, $p))->all(),
                'upcoming' => $receivables->filter($isUpcoming)->values()->map(fn ($t) => $this->row($t, $p))->all(),
            ],
            'payable' => [
                'total' => (int) $payables->sum('amount'),
                'overdue_total' => (int) $payables->filter($isOverdue)->sum('amount'),
                'overdue' => $payables->filter($isOverdue)->values()->map(fn ($t) => $this->row($t, $p))->all(),
                'upcoming' => $payables->filter($isUpcoming)->values()->map(fn ($t) => $this->row($t, $p))->all(),
            ],
            // Everything clients owe (contract balances + pending income outside contracts).
            'owed_by_clients' => \App\Support\Receivables::summary(),
            'contracts_with_balance' => [
                'total' => (int) $contracts->sum('remaining'),
                'items' => $contracts->take(10)->all(),
            ],
            'recent' => WorkTransaction::query()->with(['client:id,name', 'project:id,title'])
                ->whereDate('transaction_date', '>=', $p->weekStart)->whereDate('transaction_date', '<=', $p->today)
                ->latest('transaction_date')->latest('id')->limit(10)->get()
                ->map(fn ($t) => $this->row($t, $p))->all(),
        ];
    }

    protected function row(WorkTransaction $t, ReportPeriod $p): array
    {
        $date = $t->transaction_date?->toDateString();

        return [
            'id' => $t->id,
            'title' => $t->title,
            'type' => $t->type,
            'status' => $t->status,
            'amount' => (int) $t->amount,
            'date' => ReportPeriod::date($t->transaction_date),
            'days' => $date ? $p->daysUntil($date) : null,
            'client' => $t->client?->name,
            'client_id' => $t->client_id,
            'project' => $t->project?->title,
        ];
    }
}
