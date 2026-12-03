<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Free text for anything the catalogue does not offer.
     *
     * Kept separate from `message`: a visitor's general note and a concrete
     * "I also need X" are different things, and the second one is a gap in the
     * catalogue worth spotting. Keeping them apart means the admin can read
     * these on their own and decide what to add as a real module.
     *
     * The email column is deliberately left in place — the form no longer asks
     * for it, but requests taken before that change still carry one.
     */
    public function up(): void
    {
        Schema::table('pricing_requests', function (Blueprint $table) {
            $table->text('custom_features')->nullable()->after('message');
        });
    }

    public function down(): void
    {
        Schema::table('pricing_requests', function (Blueprint $table) {
            $table->dropColumn('custom_features');
        });
    }
};
