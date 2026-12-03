<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_members', function (Blueprint $table) {
            $table->id();

            // Translatable, unlike a testimonial's name: a team member appears on
            // every language's About page, and a Latin-script page with a name in
            // Persian script reads as broken. Empty locales fall back to Persian.
            $table->json('name');
            $table->json('role')->nullable();        // job title, e.g. "Backend developer"
            $table->json('bio')->nullable();         // two or three sentences for the client

            $table->string('photo')->nullable();

            // Plain list, not translated: skills are mostly tool names
            // (Laravel, Figma, SEO) that are written the same in every language.
            $table->json('skills')->nullable();

            $table->unsignedTinyInteger('experience_years')->nullable();

            // [{platform: 'linkedin', url: 'https://...'}, ...] — platforms come
            // from SocialLink::PLATFORMS so the same icons are reused.
            $table->json('links')->nullable();

            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_members');
    }
};
