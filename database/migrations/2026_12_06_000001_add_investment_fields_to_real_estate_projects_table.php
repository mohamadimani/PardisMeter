<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('real_estate_projects', function (Blueprint $table) {
            // Amounts are whole Toman (no decimals) to avoid rounding drift.
            $table->string('builder_name')->nullable()->after('neighborhood');
            $table->string('video_url')->nullable()->after('gallery');
            $table->unsignedSmallInteger('duration_months')->nullable()->after('estimated_completion_date');

            // Investment sheet shown on the project page.
            $table->decimal('investable_area', 12, 2)->nullable()->after('built_area');
            $table->unsignedBigInteger('base_price_per_meter')->nullable()->after('investable_area');
            $table->unsignedBigInteger('similar_area_price_per_meter')->nullable()->after('base_price_per_meter');
            $table->unsignedBigInteger('min_investment_amount')->nullable()->after('similar_area_price_per_meter');
            // Per-floor multiplier on the base price, e.g. {"1":1,"2":1.03,"7":1.15}.
            $table->json('floor_coefficients')->nullable()->after('min_investment_amount');

            // Controls the badge/banner and whether the calculator is shown.
            // coming_soon | open | closed. Nothing here accepts money.
            $table->string('investment_status', 20)->default('closed')->after('floor_coefficients');
        });
    }

    public function down(): void
    {
        Schema::table('real_estate_projects', function (Blueprint $table) {
            $table->dropColumn([
                'builder_name', 'video_url', 'duration_months', 'investable_area',
                'base_price_per_meter', 'similar_area_price_per_meter',
                'min_investment_amount', 'floor_coefficients', 'investment_status',
            ]);
        });
    }
};
