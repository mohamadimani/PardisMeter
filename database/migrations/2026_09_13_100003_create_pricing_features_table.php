<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_features', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pricing_feature_group_id')->nullable()->constrained()->nullOnDelete();

            $table->json('title');
            $table->json('description')->nullable();  // the small grey line under the label
            $table->string('icon')->nullable();

            $table->unsignedBigInteger('price')->default(0);

            // fixed → the price is added as-is
            // from  → shown as "از X تومان"; still added, but signals it can grow
            // free  → shown as "رایگان" and adds nothing
            $table->string('price_type', 20)->default('fixed');

            // Part of the base package: rendered ticked and disabled, and never
            // added to the total (its cost already sits in the tab's base_price).
            // This is what makes the "shared, always-there" list the user asked
            // for, without a second table.
            $table->boolean('is_included')->default(false);

            // Ticked when the page opens, but the visitor may untick it.
            $table->boolean('is_default_checked')->default(false);

            // Appears under every tab. Saves attaching the same row to all five.
            $table->boolean('is_global')->default(false);

            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
            $table->index('is_global');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_features');
    }
};
