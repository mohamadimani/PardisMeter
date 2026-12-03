<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Headings that break the checkbox list into readable blocks ("هسته و
     * زیرساخت", "فروش", "سئو"). Without them a tab with thirty modules is one
     * undifferentiated wall and nobody reads to the bottom.
     */
    public function up(): void
    {
        Schema::create('pricing_feature_groups', function (Blueprint $table) {
            $table->id();

            $table->json('title');
            $table->string('icon')->nullable();

            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_feature_groups');
    }
};
