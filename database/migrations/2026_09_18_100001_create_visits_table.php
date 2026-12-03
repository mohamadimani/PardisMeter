<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per page view, written after the response has been sent.
     *
     * Raw rows are pruned after 90 days; visit_daily_stats keeps the rolled-up
     * numbers for ever, so the long-term trend survives the pruning.
     */
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();

            // ── Who ──────────────────────────────────────────────────────
            // Stored in full, as chosen: it is what lets you block a specific
            // nuisance by hand. 45 chars fits an IPv6 address.
            $table->string('ip_address', 45)->nullable();

            // Groups page views into one visit without a cookie: a hash of
            // ip + user agent + a daily salt. The salt rotates each day, so the
            // same person is not traceable across days from this column alone.
            $table->string('visitor_key', 64)->nullable()->index();

            // Groups consecutive views (30-minute window) into a session.
            $table->string('session_key', 64)->nullable()->index();

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // ── What ─────────────────────────────────────────────────────
            $table->string('method', 10)->default('GET');
            $table->string('path', 500);
            $table->string('query', 500)->nullable();
            $table->string('locale', 8)->nullable();
            $table->unsignedSmallInteger('status')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();   // server render time

            // ── Where from ───────────────────────────────────────────────
            $table->string('referer', 500)->nullable();
            $table->string('referer_host', 255)->nullable()->index();

            // direct | search | social | referral | internal | campaign
            $table->string('referer_type', 20)->nullable()->index();
            $table->string('search_engine', 50)->nullable();

            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 100)->nullable();

            // ── With what ────────────────────────────────────────────────
            $table->text('user_agent')->nullable();
            $table->string('device_type', 20)->nullable()->index();  // desktop|mobile|tablet|bot
            $table->string('browser', 50)->nullable();
            $table->string('browser_version', 20)->nullable();
            $table->string('platform', 50)->nullable();              // OS

            $table->string('country', 2)->nullable()->index();

            // ── Human or machine ─────────────────────────────────────────
            // is_bot is decided from the user agent at write time; a crawler
            // announcing itself is caught here.
            $table->boolean('is_bot')->default(false)->index();
            $table->string('bot_name', 60)->nullable();

            // Flipped to true only when the browser runs the beacon script.
            // A crawler that lies about its user agent still fails to do this,
            // which is what makes "real people" a number you can trust rather
            // than a guess from a string anyone can forge.
            $table->boolean('is_human_verified')->default(false)->index();

            // Filled in by the beacon when the visitor leaves the page.
            $table->unsignedInteger('time_on_page')->nullable();
            $table->unsignedSmallInteger('screen_width')->nullable();

            $table->timestamp('created_at')->nullable()->index();

            // Dashboard queries are almost always "this range, excluding bots".
            $table->index(['created_at', 'is_bot']);
            $table->index(['path', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
