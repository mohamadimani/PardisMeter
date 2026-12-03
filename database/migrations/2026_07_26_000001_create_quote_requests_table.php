<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quote_requests', function (Blueprint $table) {
            $table->id();

            // Who is asking
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('phone');
            $table->string('email')->nullable();

            // What they want
            $table->string('product')->nullable();     // product name / title
            $table->string('grade')->nullable();        // optional grade
            $table->string('quantity')->nullable();     // free amount, e.g. "5000"
            $table->string('unit', 20)->nullable();     // liter | kg | ton | drum
            $table->string('packaging', 20)->nullable();// drum | ibc | bulk
            $table->text('message')->nullable();        // extra notes

            // Pipeline
            $table->string('status', 20)->default('new')->index(); // new|contacted|quoted|closed
            $table->boolean('is_read')->default(false)->index();
            $table->timestamp('read_at')->nullable();
            $table->text('admin_notes')->nullable();

            // Context
            $table->string('locale', 8)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_requests');
    }
};
