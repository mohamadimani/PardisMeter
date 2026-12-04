<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('real_estate_project_id')->constrained('real_estate_projects')->cascadeOnDelete();

            $table->string('unit_number', 80);
            $table->string('unit_type')->default('apartment');
            $table->smallInteger('floor')->nullable();
            $table->decimal('area', 9, 2)->nullable();
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->unsignedTinyInteger('bathrooms')->nullable();
            $table->unsignedTinyInteger('parking_count')->default(0);
            $table->boolean('has_storage')->default(false);
            $table->boolean('has_balcony')->default(false);
            $table->string('orientation')->nullable();

            $table->json('description')->nullable();
            $table->json('features')->nullable();
            $table->string('plan_image')->nullable();
            $table->json('images')->nullable();

            $table->string('status')->default('available');
            $table->boolean('is_listed')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['real_estate_project_id', 'unit_number']);
            $table->index(['is_listed', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_units');
    }
};
