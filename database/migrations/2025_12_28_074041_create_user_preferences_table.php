<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->onDelete('cascade');
            $table->decimal('preferred_price_min', 10, 2)->nullable();
            $table->decimal('preferred_price_max', 10, 2)->nullable();
            $table->json('preferred_categories')->nullable();
            $table->json('preferred_brands')->nullable();
            $table->json('viewed_categories')->nullable();
            $table->json('interacted_categories')->nullable();
            $table->json('notification_preferences')->nullable();
            $table->json('shopping_habits')->nullable();
            $table->integer('interaction_count')->default(0);
            $table->timestamp('last_interaction_at')->nullable();
            $table->string('last_interaction_type')->nullable();
            $table->timestamp('preferences_updated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_preferences');
    }
};