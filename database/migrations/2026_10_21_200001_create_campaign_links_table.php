<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tracked links for the places the site is advertised (Divar, Basalam,
 * an Instagram bio…). bamboweb.ir/go/{slug} counts the click and forwards
 * to target_path with utm_* parameters, so the visit is attributed even when
 * the app the visitor came from sends no Referer header.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_links', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();          // the part after /go/
            $table->string('name', 120);                   // shown in the panel only
            $table->string('source', 60);                  // utm_source, e.g. divar
            $table->string('medium', 60)->nullable();      // utm_medium, e.g. ad, bio
            $table->string('campaign', 100)->nullable();   // utm_campaign
            $table->string('target_path', 255)->default('/fa');
            $table->unsignedInteger('clicks')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_links');
    }
};
