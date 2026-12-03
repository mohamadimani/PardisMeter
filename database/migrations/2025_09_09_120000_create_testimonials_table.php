<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();

            // The name stays a plain string: a person's name is not translated.
            $table->string('name');

            // Translatable, like every other content model here.
            $table->json('role')->nullable();       // job title / company
            $table->json('quote');

            // 1–5. Stored as an integer rather than a float: half stars invite
            // fiddling and read as fake precision on a testimonial.
            $table->unsignedTinyInteger('rating')->default(5);

            // Optional: which project this client bought, for context.
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();

            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
    }
};
