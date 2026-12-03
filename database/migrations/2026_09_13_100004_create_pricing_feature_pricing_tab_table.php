<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Many-to-many rather than a tab_id column on the feature: a module like
     * "درگاه پرداخت" belongs to both the shop tab and the LMS tab but not to the
     * corporate one. A single owner column would force a duplicate row per tab,
     * and the admin would then have to edit the same price in several places.
     *
     * Features flagged is_global skip this table entirely.
     */
    public function up(): void
    {
        Schema::create('pricing_feature_pricing_tab', function (Blueprint $table) {
            $table->foreignId('pricing_feature_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pricing_tab_id')->constrained()->cascadeOnDelete();

            $table->primary(['pricing_feature_id', 'pricing_tab_id'], 'pricing_feature_tab_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_feature_pricing_tab');
    }
};
