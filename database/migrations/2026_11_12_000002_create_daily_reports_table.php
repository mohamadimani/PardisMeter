<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One stored morning report per Tehran day (App\Support\ExecutiveReport).
 * report_date is unique, so the 09:00 schedule, opening the page and the
 * refresh button all update the same row instead of adding copies.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_reports', function (Blueprint $table) {
            $table->id();
            $table->date('report_date')->unique();
            $table->longText('data');                 // the computed snapshot (JSON)
            $table->longText('ai_analysis')->nullable(); // phase 2: the AI's reading of it
            $table->string('ai_status')->nullable();  // ok | failed | skipped
            $table->dateTime('generated_at');
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete(); // null = scheduler
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_reports');
    }
};
