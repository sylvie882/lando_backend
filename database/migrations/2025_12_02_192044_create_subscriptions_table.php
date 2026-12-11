<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->enum('frequency', ['weekly', 'biweekly', 'monthly', 'quarterly']);
            $table->json('products'); // JSON array of product IDs with quantities
            $table->date('start_date');
            $table->date('next_delivery_date');
            $table->enum('status', ['active', 'paused', 'cancelled', 'completed']);
            $table->integer('deliveries_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};