<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('real_estate_projects', function (Blueprint $table) {
            $table->id();
            $table->json('title')->nullable();
            $table->json('slug')->nullable();
            $table->json('short_description')->nullable();
            $table->json('description')->nullable();
            $table->json('address')->nullable();

            $table->string('property_type')->default('residential');
            $table->string('status')->default('planning');
            $table->string('province')->nullable();
            $table->string('city')->nullable();
            $table->string('neighborhood')->nullable();

            $table->decimal('land_area', 12, 2)->nullable();
            $table->decimal('built_area', 12, 2)->nullable();
            $table->unsignedSmallInteger('floors_count')->nullable();
            $table->unsignedTinyInteger('construction_progress')->default(0);
            $table->date('start_date')->nullable();
            $table->date('estimated_completion_date')->nullable();

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('location_url', 2048)->nullable();

            $table->json('amenities')->nullable();
            $table->string('cover_image')->nullable();
            $table->json('gallery')->nullable();

            $table->boolean('is_published')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);

            $table->json('meta_title')->nullable();
            $table->json('meta_description')->nullable();
            $table->string('og_image')->nullable();
            $table->boolean('is_indexable')->default(false);

            $table->timestamps();

            $table->index(['is_published', 'is_featured']);
            $table->index(['property_type', 'status']);
            $table->index(['province', 'city']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('real_estate_projects');
    }
};
