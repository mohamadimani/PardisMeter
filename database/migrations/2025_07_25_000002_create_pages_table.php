<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();

            // Translatable content (JSON: {"fa": "...", "en": "...", ...})
            $table->json('title')->nullable();
            $table->json('slug')->nullable();
            $table->json('excerpt')->nullable();
            $table->json('body')->nullable();

            $table->string('template')->default('default'); // default|about|... custom blade
            $table->string('featured_image')->nullable();
            $table->json('featured_image_alt')->nullable();

            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);

            // SEO overrides (fall back to global settings when empty)
            $table->json('meta_title')->nullable();
            $table->json('meta_description')->nullable();
            $table->json('meta_keywords')->nullable();
            $table->string('og_image')->nullable();
            $table->string('canonical_url')->nullable();
            $table->boolean('is_indexable')->default(true); // false => noindex

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
