<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * History of content seeders run from the admin panel (Database Tools page),
     * so the admin can see which articles/projects were already imported.
     *
     * Runs from the terminal are not recorded — only the panel writes here.
     */
    public function up(): void
    {
        Schema::create('seeder_runs', function (Blueprint $table) {
            $table->id();
            $table->string('seeder')->index();          // short class name, e.g. AddUiUxArticleSeeder
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('succeeded')->default(true);
            $table->text('output')->nullable();         // console output or the error message
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seeder_runs');
    }
};
