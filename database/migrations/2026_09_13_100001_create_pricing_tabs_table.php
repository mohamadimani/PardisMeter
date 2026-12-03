<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_tabs', function (Blueprint $table) {
            $table->id();

            // A technical key, NOT a translated slug: this never appears as a URL
            // segment, only as ?tab=shop so a visitor can be linked straight to
            // one tab. Kept short so the unique index stays well inside the
            // InnoDB key limit under utf8mb4.
            $table->string('slug', 60)->unique();

            $table->json('title');
            $table->json('tagline')->nullable();      // one line under the tab title
            $table->json('description')->nullable();  // paragraph above the feature list

            $table->string('icon')->nullable();       // heroicon name

            // Toman. An integer, not a decimal: the currency has no minor unit
            // and a float would only invite rounding drift in the running total.
            $table->unsignedBigInteger('base_price')->default(0);
            $table->json('base_note')->nullable();    // what the base price already covers

            $table->boolean('is_popular')->default(false);   // draws the "محبوب" badge
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_tabs');
    }
};
