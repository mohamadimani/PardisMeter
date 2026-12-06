<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            // Financial records must never disappear with their parents.
            $table->foreignId('investor_id')->constrained('investors')->restrictOnDelete();
            $table->foreignId('real_estate_project_id')->constrained('real_estate_projects')->restrictOnDelete();
            $table->foreignId('property_unit_id')->nullable()->constrained('property_units')->nullOnDelete();
            $table->smallInteger('floor')->nullable();
            $table->decimal('area', 12, 2);
            $table->unsignedBigInteger('price_per_meter'); // Toman, locked at order time
            $table->unsignedBigInteger('amount');          // Toman
            $table->string('input_mode', 10);              // area | amount
            $table->string('status', 20)->default('pending_payment')->index();
            $table->timestamps();

            $table->index(['real_estate_project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investments');
    }
};
