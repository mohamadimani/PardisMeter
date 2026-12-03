<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A standalone pricing tab belongs to a product page of its own (مطب یار at
 * /fa/matabyar): it is left out of the /pricing calculator, and the modules
 * marked "in every tab" are not added to it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pricing_tabs', 'is_standalone')) {
            Schema::table('pricing_tabs', function (Blueprint $table) {
                $table->boolean('is_standalone')->default(false)->after('is_popular');
            });
        }
    }

    public function down(): void
    {
        Schema::table('pricing_tabs', fn (Blueprint $table) => $table->dropColumn('is_standalone'));
    }
};
