<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What panel users did: sign-ins and sign-outs (and failed attempts), and every
 * record they created, changed or deleted, with the old and new value of each
 * changed field. Written by App\Support\ActivityLogger.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            // Who. Kept as plain ids rather than cascading keys, so a log
            // outlives the account it describes.
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('impersonator_id')->nullable(); // a super admin acting as user_id

            $table->string('event', 40)->index(); // login, logout, login_failed, created, updated, deleted, impersonate_*

            // What, kept as it was at the time even if the record is later deleted.
            $table->string('subject_type', 150)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label', 255)->nullable();
            $table->json('changes')->nullable(); // {field: [old, new]}

            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('url', 500)->nullable();

            $table->timestamp('created_at')->nullable()->index();

            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
