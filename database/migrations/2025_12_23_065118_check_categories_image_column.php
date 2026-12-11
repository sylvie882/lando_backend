<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Check if the image column exists
        if (!Schema::hasColumn('categories', 'image')) {
            // Column doesn't exist, add it
            Schema::table('categories', function (Blueprint $table) {
                $table->string('image')->nullable()->after('description');
            });
        } else {
            // Column exists, ensure it's nullable
            Schema::table('categories', function (Blueprint $table) {
                $table->string('image')->nullable()->change();
            });
        }
    }

    public function down()
    {
        // We don't want to drop the column in rollback
        // Just leave it as is or make it nullable
        Schema::table('categories', function (Blueprint $table) {
            if (Schema::hasColumn('categories', 'image')) {
                $table->string('image')->nullable()->change();
            }
        });
    }
};