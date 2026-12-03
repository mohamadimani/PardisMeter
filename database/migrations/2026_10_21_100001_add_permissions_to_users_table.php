<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-user access to the admin panel's sections.
     *
     *  is_super_admin  sees everything, and alone manages users and the
     *                  database tools page
     *  permissions     section keys a colleague may open (App\Support\AdminPermissions)
     *
     * Everyone who could enter the panel before this migration becomes a super
     * admin, so nobody loses access on deploy.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_super_admin')->default(false)->after('is_admin');
            $table->json('permissions')->nullable()->after('is_super_admin');
        });

        DB::table('users')->where('is_admin', true)->update(['is_super_admin' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_super_admin', 'permissions']);
        });
    }
};
