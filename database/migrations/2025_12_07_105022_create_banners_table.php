<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->text('description')->nullable();
            $table->string('image'); // Desktop image
            $table->string('mobile_image')->nullable(); // Mobile optimized image
            $table->string('button_text')->nullable();
            $table->string('button_link')->nullable();
            $table->integer('order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();
            $table->enum('type', ['homepage', 'category', 'promotional', 'sidebar'])->default('homepage');
            $table->string('category_slug')->nullable(); // For category-specific banners
            $table->json('target_audience')->nullable(); // User segments
            $table->json('attributes')->nullable();
            $table->integer('clicks')->default(0);
            $table->integer('impressions')->default(0);
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes for performance
            $table->index(['type', 'is_active']);
            $table->index(['start_date', 'end_date']);
            $table->index('order');
        });
    }

    public function down()
    {
        Schema::dropIfExists('banners');
    }
};