<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where each message and request came from: the source of the sender's visit
 * that day (see App\Support\Analytics\Attribution) — "divar", "google",
 * "direct"… — and the campaign name when the visit came through a tagged link.
 */
return new class extends Migration
{
    protected const TABLES = ['contact_messages', 'quote_requests', 'pricing_requests'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                if (! Schema::hasColumn($name, 'source')) {
                    $table->string('source', 100)->nullable()->index();
                    $table->string('source_campaign', 100)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn(['source', 'source_campaign']);
            });
        }
    }
};
