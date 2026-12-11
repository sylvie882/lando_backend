<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ProductController::index() filters on is_active (always), is_featured,
 * stock_quantity, and price, and sorts by price/rating/created_at/sold_count
 * on every listing request — but only category_id and vendor_id had indexes
 * (from their foreignId()->constrained() FK definitions). Every other
 * filter/sort was a full table scan. This adds the missing indexes plus one
 * composite index matching the most common query shape (active products,
 * newest first).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index('is_active');
            $table->index('is_featured');
            $table->index('stock_quantity');
            $table->index('price');
            $table->index('sold_count');
            $table->index(['is_active', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->dropIndex(['is_featured']);
            $table->dropIndex(['stock_quantity']);
            $table->dropIndex(['price']);
            $table->dropIndex(['sold_count']);
            $table->dropIndex(['is_active', 'created_at']);
        });
    }
};
