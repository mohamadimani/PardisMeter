<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('campaign_links');
    }

    public function down(): void
    {
        Schema::create('campaign_links', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name', 120);
            $table->string('source', 60);
            $table->string('medium', 60)->nullable();
            $table->string('campaign', 100)->nullable();
            $table->string('target_path', 255)->default('/fa');
            $table->unsignedInteger('clicks')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }
};
