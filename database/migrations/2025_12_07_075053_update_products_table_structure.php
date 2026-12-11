<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Check if images column exists
            if (Schema::hasColumn('products', 'images')) {
                // First, split the images data
                // We'll handle this in the migration using DB::raw
                
                // Add new columns
                $table->string('thumbnail')->nullable()->after('barcode');
                $table->json('gallery')->nullable()->after('thumbnail');
                $table->integer('views')->default(0)->after('sold_count');
                
                // Note: We'll need to write a script to migrate data from images to thumbnail/gallery
                // This should be done in a separate artisan command for safety
            } else {
                // If images column doesn't exist, just add new columns
                $table->string('thumbnail')->nullable()->after('barcode');
                $table->json('gallery')->nullable()->after('thumbnail');
                $table->integer('views')->default(0)->after('sold_count');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['thumbnail', 'gallery', 'views']);
        });
    }
};