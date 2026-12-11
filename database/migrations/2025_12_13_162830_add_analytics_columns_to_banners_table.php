<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('banners', function (Blueprint $table) {
            // Check if column exists before adding it
            if (!Schema::hasColumn('banners', 'clicks')) {
                $table->integer('clicks')->default(0);
            }
            
            if (!Schema::hasColumn('banners', 'impressions')) {
                $table->integer('impressions')->default(0);
            }
            
            if (!Schema::hasColumn('banners', 'conversions')) {
                $table->integer('conversions')->default(0);
            }
            
            if (!Schema::hasColumn('banners', 'target_audience')) {
                $table->json('target_audience')->nullable();
            }
            
            if (!Schema::hasColumn('banners', 'attributes')) {
                $table->json('attributes')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn([
                'clicks',
                'impressions',
                'conversions',
                'target_audience',
                'attributes'
            ]);
        });
    }
};