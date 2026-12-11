<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Check if delivery_staff table exists
        if (!Schema::hasTable('delivery_staff')) {
            Schema::create('delivery_staff', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('phone')->unique();
                $table->string('password');
                $table->string('avatar')->nullable();
                $table->text('address')->nullable();
                $table->enum('vehicle_type', ['bike', 'car', 'scooter', 'motorcycle', 'van', 'truck'])->default('bike');
                $table->string('vehicle_number')->nullable();
                $table->string('license_number')->nullable();
                $table->string('license_image')->nullable();
                $table->string('id_proof')->nullable();
                $table->decimal('current_latitude', 10, 8)->nullable();
                $table->decimal('current_longitude', 11, 8)->nullable();
                $table->string('current_location')->nullable();
                $table->enum('status', ['active', 'inactive', 'suspended', 'on_leave'])->default('active');
                $table->decimal('rating', 3, 2)->default(5.0);
                $table->integer('total_deliveries')->default(0);
                $table->integer('completed_deliveries')->default(0);
                $table->integer('failed_deliveries')->default(0);
                $table->decimal('total_earnings', 10, 2)->default(0);
                $table->decimal('total_distance', 10, 2)->default(0);
                $table->decimal('commission_rate', 5, 2)->default(15.00);
                $table->json('availability_schedule')->nullable();
                $table->boolean('is_online')->default(false);
                $table->timestamp('last_login_at')->nullable();
                $table->timestamp('last_location_update_at')->nullable();
                $table->string('device_token')->nullable();
                $table->string('device_type')->nullable();
                $table->rememberToken();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Check if delivery_assignments table exists
        if (!Schema::hasTable('delivery_assignments')) {
            Schema::create('delivery_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('delivery_id')->constrained('deliveries')->onDelete('cascade');
                $table->foreignId('delivery_staff_id')->constrained('delivery_staff')->onDelete('cascade');
                $table->enum('assignment_type', ['auto', 'manual', 'bulk'])->default('auto');
                $table->foreignId('assigned_by')->nullable()->constrained('users');
                $table->enum('status', ['pending', 'accepted', 'rejected', 'timeout', 'cancelled'])->default('pending');
                $table->text('notes')->nullable();
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('rejected_at')->nullable();
                $table->timestamps();
            });
        }

        // Check if users table has delivery_staff_id column
        if (!Schema::hasColumn('users', 'delivery_staff_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('delivery_staff_id')->nullable()->after('id')->constrained('delivery_staff')->nullOnDelete();
            });
        }

        // Check if users table has type column
        if (!Schema::hasColumn('users', 'type')) {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('type', ['customer', 'admin', 'delivery_staff', 'vendor'])->default('customer')->after('delivery_staff_id');
            });
        }

        // Check if deliveries table has delivery_staff_id column
        // (from error message, it already exists, so we'll just make sure foreign key exists)
        if (Schema::hasColumn('deliveries', 'delivery_staff_id')) {
            // Check if foreign key exists
            $foreignKeys = DB::select("
                SELECT CONSTRAINT_NAME 
                FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'deliveries' 
                AND COLUMN_NAME = 'delivery_staff_id'
            ");
            
            if (empty($foreignKeys)) {
                Schema::table('deliveries', function (Blueprint $table) {
                    $table->foreign('delivery_staff_id')->references('id')->on('delivery_staff')->nullOnDelete();
                });
            }
        } else {
            // If column doesn't exist, add it
            Schema::table('deliveries', function (Blueprint $table) {
                $table->foreignId('delivery_staff_id')->nullable()->after('order_id')->constrained('delivery_staff')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Don't drop tables in down() to avoid data loss
        // Only remove foreign keys if needed
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropForeign(['delivery_staff_id']);
        });
        
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['delivery_staff_id']);
            $table->dropColumn(['delivery_staff_id', 'type']);
        });
        
        Schema::dropIfExists('delivery_assignments');
        Schema::dropIfExists('delivery_staff');
    }
};