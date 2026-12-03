<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Festivals (Black Friday, Yalda, Nowruz, …): a landing page at
 * /fa/offer/{slug} with packages at a festival price, and the orders paid
 * for them through the online gateway. See App\Models\Festival.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('festivals')) {
            Schema::create('festivals', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('slug')->unique();
                $table->string('headline')->nullable();
                $table->text('subtitle')->nullable();
                // Tehran calendar days: the festival runs from the start of
                // starts_on to the end of ends_on, Tehran time.
                $table->date('starts_on');
                $table->date('ends_on');
                $table->boolean('is_active')->default(true);
                $table->text('common_features')->nullable();   // one per line
                $table->json('packages')->nullable();
                $table->json('faqs')->nullable();
                $table->boolean('show_banner')->default(true);
                $table->string('banner_text')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('festival_orders')) {
            Schema::create('festival_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('festival_id')->constrained()->cascadeOnDelete();
                $table->string('code', 20)->unique();            // shown to the customer
                $table->string('package_key', 40);
                $table->string('package_title');
                $table->unsignedBigInteger('amount');            // toman
                $table->string('name');
                $table->string('phone', 30);
                $table->string('business_name')->nullable();
                $table->string('domain')->nullable();
                $table->text('notes')->nullable();
                // pending → paid | failed; "request" = saved without payment
                // because no gateway is configured yet.
                $table->string('status', 20)->default('pending');
                $table->string('authority', 100)->nullable()->index();
                $table->string('ref_id', 100)->nullable();
                $table->string('card_pan', 30)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('festival_orders');
        Schema::dropIfExists('festivals');
    }
};
