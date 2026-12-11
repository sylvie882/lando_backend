<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // First, update the table schema to make image nullable
        Schema::table('banners', function (Blueprint $table) {
            $table->string('image')->nullable()->change();
            $table->string('mobile_image')->nullable()->change();
        });

        // Clean up placeholder data
        DB::table('banners')->where('image', 'banners/placeholder.jpg')->update(['image' => null]);
        DB::table('banners')->where('mobile_image', 'banners/placeholder.jpg')->update(['mobile_image' => null]);
        
        // Also clean up any empty strings
        DB::table('banners')->where('image', '')->update(['image' => null]);
        DB::table('banners')->where('mobile_image', '')->update(['mobile_image' => null]);
    }

    public function down()
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->string('image')->nullable(false)->change();
            $table->string('mobile_image')->nullable(false)->change();
        });
    }
};