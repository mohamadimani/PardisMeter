<?php

namespace App\Support;

use App\Models\WorkProject;
use App\Models\WorkTransaction;

/**
 * «طلب از مشتری‌ها»: what clients still owe us.
 *
 *  = contract balances: for every non-cancelled project with a contract
 *    amount, the amount minus its paid income transactions
 *  + pending income transactions that are not part of such a contract
 *    (no project, or a project without a contract amount)
 *
 * A pending payment for a contracted project is already inside its balance,
 * so it is not counted twice. Before this, only pending transactions counted
 * and a half-paid 10-million project showed 0 owed.
 */
class Receivables
{
    /** @return array{total: int, contracts: int, pending_outside_contracts: int} */
    public static function summary(): array
    {
        $contracted = WorkProject::query()
            ->where('status', '!=', 'cancelled')->whereNotNull('budget')->where('budget', '>', 0)
            ->withSum(['transactions as received_total' => fn ($q) => $q->where('type', 'income')->where('status', 'paid')], 'amount')
            ->get(['id', 'budget']);

        $contracts = (int) $contracted->sum(fn ($p) => max(0, (int) $p->budget - (int) $p->received_total));

        $outside = (int) WorkTransaction::query()->where('type', 'income')->where('status', 'pending')
            ->where(fn ($q) => $q->whereNull('work_project_id')->orWhereNotIn('work_project_id', $contracted->pluck('id')))
            ->sum('amount');

        return ['total' => $contracts + $outside, 'contracts' => $contracts, 'pending_outside_contracts' => $outside];
    }

    public static function total(): int
    {
        return static::summary()['total'];
    }
}
