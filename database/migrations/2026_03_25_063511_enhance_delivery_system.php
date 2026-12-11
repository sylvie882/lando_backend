<?php
/**
 * ================================================================
 *  Migration: Enhance delivery system columns
 *  File: database/migrations/2024_01_01_enhance_delivery_system.php
 * ================================================================
 *  Run: php artisan migrate
 * ================================================================
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Enhance deliveries table ───────────────────────────────
        Schema::table('deliveries', function (Blueprint $table) {
            if (!Schema::hasColumn('deliveries', 'today_earnings')) {
                // delivery_fee, rating, delivery_otp etc. already exist per your models
                // Add any missing columns safely:
            }
            if (!Schema::hasColumn('deliveries', 'actual_delivery_time')) {
                $table->timestamp('actual_delivery_time')->nullable();
            }
            if (!Schema::hasColumn('deliveries', 'location_updated_at')) {
                $table->timestamp('location_updated_at')->nullable();
            }
        });

        // ── Enhance users table for delivery drivers ───────────────
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'is_online')) {
                $table->boolean('is_online')->default(false)->after('remember_token');
            }
            if (!Schema::hasColumn('users', 'current_latitude')) {
                $table->decimal('current_latitude', 10, 7)->nullable();
                $table->decimal('current_longitude', 10, 7)->nullable();
                $table->timestamp('location_updated_at')->nullable();
            }
            if (!Schema::hasColumn('users', 'vehicle_type')) {
                $table->string('vehicle_type')->nullable();
                $table->string('vehicle_number')->nullable();
            }
            if (!Schema::hasColumn('users', 'delivery_rating')) {
                $table->decimal('delivery_rating', 3, 2)->default(5.00);
            }
        });

        // ── delivery_trackings table ───────────────────────────────
        if (!Schema::hasTable('delivery_trackings')) {
            Schema::create('delivery_trackings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('delivery_id')->constrained('deliveries')->cascadeOnDelete();
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->float('accuracy')->nullable();
                $table->float('speed')->nullable();
                $table->float('heading')->nullable();
                $table->unsignedTinyInteger('battery_level')->nullable();
                $table->json('device_info')->nullable();
                $table->timestamps();
                $table->index(['delivery_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_trackings');
    }
};