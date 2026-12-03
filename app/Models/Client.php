<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Client extends Model
{
    protected $fillable = ['name', 'company', 'phone', 'email', 'source', 'status', 'notes', 'created_by', 'next_followup_at', 'waiting_on'];
    protected $casts = ['last_contacted_at' => 'datetime', 'next_followup_at' => 'date'];

    public function projects(): HasMany { return $this->hasMany(WorkProject::class); }
    public function tasks(): HasMany { return $this->hasMany(WorkTask::class); }
    public function reminders(): HasMany { return $this->hasMany(WorkReminder::class); }
    public function transactions(): HasMany { return $this->hasMany(WorkTransaction::class); }
    public function followups(): HasMany { return $this->hasMany(ClientFollowup::class)->latest('contacted_at'); }

    /**
     * Code reaches the host before its migration runs: everything that reads
     * the follow-up columns checks this first.
     */
    public static function followupTracking(): bool
    {
        static $available;

        // Also reached while the panel boots (resource definitions), where a
        // missing database connection must not take the whole panel down.
        // Only "yes" is remembered: a "no" seen before the migration (or before
        // the test database is built) must not stick for the whole process.
        if ($available) {
            return true;
        }

        try {
            return $available = Schema::hasTable('client_followups') && Schema::hasColumn('clients', 'last_contacted_at');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Paid income from this client across all their projects (a transaction
     * counts if it names the client or one of the client's projects).
     */
    public function paidTotal(): int
    {
        $projectIds = $this->projects()->pluck('id');

        return (int) WorkTransaction::query()->where('type', 'income')->where('status', 'paid')
            ->where(fn ($q) => $q->where('client_id', $this->id)->orWhereIn('work_project_id', $projectIds))
            ->sum('amount');
    }

    /**
     * What this client still owes, across all projects — the same rule as
     * App\Support\Receivables: each non-cancelled contract's amount minus its
     * paid income, plus pending income not covered by such a contract.
     */
    public function debtTotal(): int
    {
        $projects = $this->projects()->where('status', '!=', 'cancelled')->whereNotNull('budget')->where('budget', '>', 0)
            ->withSum(['transactions as received_total' => fn ($q) => $q->where('type', 'income')->where('status', 'paid')], 'amount')
            ->get(['id', 'budget']);
        $contracts = (int) $projects->sum(fn ($p) => max(0, (int) $p->budget - (int) $p->received_total));

        $outside = (int) WorkTransaction::query()->where('type', 'income')->where('status', 'pending')
            ->where(fn ($q) => $q->where('client_id', $this->id)->orWhereIn('work_project_id', $this->projects()->pluck('id')))
            ->where(fn ($q) => $q->whereNull('work_project_id')->orWhereNotIn('work_project_id', $projects->pluck('id')))
            ->sum('amount');

        return $contracts + $outside;
    }

    /** last contact / next follow-up / waiting_on ← the latest follow-up. */
    public static function syncFollowupState(int $clientId): void
    {
        $client = static::query()->find($clientId);
        if (! $client) {
            return;
        }

        $latest = ClientFollowup::query()->where('client_id', $clientId)->latest('contacted_at')->latest('id')->first();
        $client->forceFill([
            'last_contacted_at' => $latest?->contacted_at,
            'next_followup_at' => $latest?->next_followup_at,
            'waiting_on' => $latest?->waiting_on,
        ])->saveQuietly();
    }
}
