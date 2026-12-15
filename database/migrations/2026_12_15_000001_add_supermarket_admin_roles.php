<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('admin_permissions')->nullable()->after('role');
        });

        // A string role column allows the supermarket roles to grow without
        // requiring a database-specific ENUM change for every new role.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(32) NOT NULL DEFAULT 'customer'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 32)->default('customer')->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('admin_permissions');
        });
        // Keep the expanded string role column on rollback so existing
        // superadmin/staff accounts are not truncated or invalidated.
    }
};
