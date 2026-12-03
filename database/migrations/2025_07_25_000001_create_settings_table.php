<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group')->default('general')->index();
            $table->string('key')->unique();
            // Value is always stored as JSON so it can hold a scalar, an array,
            // or a per-locale map like {"fa":"...","en":"..."} for translatable ones.
            $table->longText('value')->nullable();
            $table->string('type')->default('string'); // string|text|boolean|json|image|translatable
            $table->boolean('is_translatable')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
