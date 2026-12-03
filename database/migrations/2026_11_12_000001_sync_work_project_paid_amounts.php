<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * work_projects.paid_amount was typed by hand and drifted from the recorded
 * payments. From now on it follows the project's paid income transactions
 * (WorkTransaction::booted); this brings existing rows in line once.
 * Safe to run again: it only recalculates.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('work_projects')->orderBy('id')->each(function ($project) {
            $received = (int) DB::table('work_transactions')
                ->where('work_project_id', $project->id)
                ->where('type', 'income')->where('status', 'paid')
                ->sum('amount');

            DB::table('work_projects')->where('id', $project->id)->update(['paid_amount' => $received]);
        });
    }

    public function down(): void
    {
        // Nothing to undo: the old hand-typed values are not recoverable.
    }
};
