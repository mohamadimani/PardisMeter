<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkTransaction extends Model
{
    protected $fillable = ['client_id', 'work_project_id', 'type', 'title', 'amount', 'transaction_date', 'status', 'notes', 'created_by'];
    protected $casts = ['amount' => 'integer', 'transaction_date' => 'date'];

    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function project(): BelongsTo { return $this->belongsTo(WorkProject::class, 'work_project_id'); }

    /**
     * A project's "received" amount is the sum of its paid income
     * transactions, kept in work_projects.paid_amount. It used to be typed by
     * hand on the project and never followed the transactions, so a project
     * could show 0 while a payment for it was recorded (or the reverse).
     */
    protected static function booted(): void
    {
        $sync = function (self $transaction): void {
            $ids = array_filter(array_unique([
                $transaction->work_project_id,
                $transaction->getOriginal('work_project_id'),
            ]));
            foreach ($ids as $id) {
                WorkProject::syncPaidAmount((int) $id);
            }
        };

        static::saved($sync);
        static::deleted($sync);
    }
}
