<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daily rollup, kept for ever.
     *
     * The raw `visits` rows are deleted after 90 days, so without this the site
     * would have no memory of last year at all. One row per day per dimension
     * value — dimension being 'total', 'country', 'referer_type', 'device_type',
     * 'browser', 'path' — which keeps the table small while still answering
     * "where did traffic come from in Ordibehesht".
     */
    public function up(): void
    {
        Schema::create('visit_daily_stats', function (Blueprint $table) {
            $table->id();

            $table->date('date')->index();

            // 'total' has a single value row (''); the others have one row per
            // distinct value seen that day.
            $table->string('dimension', 20);
            $table->string('value', 255)->default('');

            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('visitors')->default(0);      // distinct visitor_key
            $table->unsignedInteger('sessions')->default(0);      // distinct session_key
            $table->unsignedInteger('bot_views')->default(0);
            $table->unsignedInteger('human_views')->default(0);   // beacon-confirmed

            $table->timestamps();

            // Re-running the aggregator for a day must update, never duplicate.
            $table->unique(['date', 'dimension', 'value'], 'visit_daily_unique');
            $table->index(['dimension', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_daily_stats');
    }
};
