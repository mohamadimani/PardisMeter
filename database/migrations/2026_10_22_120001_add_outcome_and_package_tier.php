<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * projects.outcome — one translatable line on the portfolio card saying what
 * the project changed for its owner, in place of the list of technologies.
 *
 * pricing_features.package_tier — the smallest of the pricing page's three
 * packages (1 basic, 2 standard, 3 complete) that includes the module; null
 * keeps it out of all of them.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('projects', 'outcome')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->json('outcome')->nullable()->after('short_description');
            });
        }

        if (! Schema::hasColumn('pricing_features', 'package_tier')) {
            Schema::table('pricing_features', function (Blueprint $table) {
                $table->unsignedTinyInteger('package_tier')->nullable()->after('is_default_checked');
            });
        }
    }

    public function down(): void
    {
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('outcome'));
        Schema::table('pricing_features', fn (Blueprint $table) => $table->dropColumn('package_tier'));
    }
};
