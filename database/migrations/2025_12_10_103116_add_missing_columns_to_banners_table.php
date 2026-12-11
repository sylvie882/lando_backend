<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            // Add any missing columns
            if (!Schema::hasColumn('banners', 'mobile_image')) {
                $table->string('mobile_image')->nullable()->after('image');
            }
            
            if (!Schema::hasColumn('banners', 'target_audience')) {
                $table->json('target_audience')->nullable()->after('category_slug');
            }
            
            if (!Schema::hasColumn('banners', 'attributes')) {
                $table->json('attributes')->nullable()->after('target_audience');
            }
            
            if (!Schema::hasColumn('banners', 'deleted_at')) {
                $table->softDeletes();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            // Remove columns if needed
            $table->dropColumn(['mobile_image', 'target_audience', 'attributes']);
            $table->dropSoftDeletes();
        });
    }
};