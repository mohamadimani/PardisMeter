<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_requests', function (Blueprint $table) {
            $table->id();

            // Kept for filtering, but every human-readable value below is a
            // SNAPSHOT taken at submit time. Prices change; a request must keep
            // showing the figure the visitor was actually quoted, and it must
            // survive the admin deleting a module afterwards.
            $table->foreignId('pricing_tab_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tab_title')->nullable();

            $table->string('name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->text('message')->nullable();

            // [{ id, title, price, price_type }, ...]
            $table->json('selected_features')->nullable();

            $table->unsignedBigInteger('base_price')->default(0);
            $table->unsignedBigInteger('total_price')->default(0);

            // Same pipeline vocabulary as quote_requests, so the two inboxes
            // behave identically for the admin.
            $table->string('status', 20)->default('new')->index();
            $table->boolean('is_read')->default(false)->index();
            $table->timestamp('read_at')->nullable();
            $table->text('admin_notes')->nullable();

            $table->string('locale', 8)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_requests');
    }
};
