<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('festival_orders') && ! Schema::hasColumn('festival_orders', 'is_reviewed')) {
            Schema::table('festival_orders', function (Blueprint $table) {
                $table->boolean('is_reviewed')->default(false)->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('festival_orders') && Schema::hasColumn('festival_orders', 'is_reviewed')) {
            Schema::table('festival_orders', function (Blueprint $table) {
                $table->dropIndex(['is_reviewed']);
                $table->dropColumn('is_reviewed');
            });
        }
    }
};
