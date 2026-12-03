<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Client follow-up tracking (morning report, phase 3).
 *
 * client_followups is the history: one row per contact. The three client
 * columns are the current state, kept in step by ClientFollowup::booted():
 *   last_contacted_at  when we last spoke to them
 *   next_followup_at   the date we promised ourselves to come back (Tehran)
 *   waiting_on         'us' (they wait for our answer/action) | 'client' | null
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_followups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->dateTime('contacted_at')->index();
            $table->string('channel')->default('call'); // call | message | meeting | other
            $table->text('note')->nullable();
            $table->date('next_followup_at')->nullable();
            $table->string('waiting_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dateTime('last_contacted_at')->nullable()->after('notes');
            $table->date('next_followup_at')->nullable()->index()->after('last_contacted_at');
            $table->string('waiting_on')->nullable()->after('next_followup_at');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['last_contacted_at', 'next_followup_at', 'waiting_on']);
        });
        Schema::dropIfExists('client_followups');
    }
};
