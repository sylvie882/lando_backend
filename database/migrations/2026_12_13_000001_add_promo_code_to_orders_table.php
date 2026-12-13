<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('orders', 'promo_code')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('promo_code')->nullable()->after('discount');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'promo_code')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('promo_code');
            });
        }
    }
};
