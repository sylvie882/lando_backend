<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personalized_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->string('offer_name');
            $table->decimal('original_price', 10, 2);
            $table->enum('discount_type', ['percentage', 'fixed']);
            $table->decimal('discount_value', 10, 2);
            $table->decimal('discounted_price', 10, 2);
            $table->enum('status', ['active', 'used', 'expired'])->default('active');
            $table->timestamp('valid_until');
            $table->json('applied_rules')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status', 'valid_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personalized_offers');
    }
};