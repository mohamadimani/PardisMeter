<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();

            // Translatable content
            $table->json('title')->nullable();
            $table->json('slug')->nullable();
            $table->json('short_description')->nullable();
            $table->json('description')->nullable();
            $table->json('client')->nullable();          // client / employer name
            $table->json('role')->nullable();            // my role on the project
            $table->json('image_alt')->nullable();

            // Portfolio meta
            $table->string('category')->nullable();      // shop | corporate | personal | service | crm | cms | other
            $table->json('tech')->nullable();            // ["Laravel", "Tailwind", ...] — shared across locales
            $table->string('project_url')->nullable();   // live demo
            $table->string('repo_url')->nullable();      // source code
            $table->date('completed_at')->nullable();

            // Media
            $table->string('image')->nullable();         // cover
            $table->json('gallery')->nullable();         // extra screenshots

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
        Schema::dropIfExists('projects');
    }
};
