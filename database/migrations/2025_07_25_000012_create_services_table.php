<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();

            // Translatable content
            $table->json('title')->nullable();
            $table->json('slug')->nullable();
            $table->json('short_description')->nullable();
            $table->json('description')->nullable();

            $table->string('icon')->nullable();          // heroicon name, e.g. heroicon-o-bolt
            $table->string('image')->nullable();
            $table->json('image_alt')->nullable();

            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);

            // SEO
            $table->json('meta_title')->nullable();
            $table->json('meta_description')->nullable();
            $table->string('og_image')->nullable();
            $table->boolean('is_indexable')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
