<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('tracking_number')->nullable()->unique()->after('order_number');
            $table->timestamp('shipped_at')->nullable()->after('tracking_number');
            $table->timestamp('estimated_delivery')->nullable()->after('shipped_at');
            $table->timestamp('actual_delivery')->nullable()->after('estimated_delivery');
            $table->string('carrier')->nullable()->after('actual_delivery');
            $table->string('carrier_tracking_url')->nullable()->after('carrier');
            $table->json('tracking_data')->nullable()->after('carrier_tracking_url');
        });

        Schema::table('deliveries', function (Blueprint $table) {
            $table->decimal('current_latitude', 10, 8)->nullable();
            $table->decimal('current_longitude', 10, 8)->nullable();
            $table->timestamp('location_updated_at')->nullable();
            $table->string('driver_name')->nullable();
            $table->string('driver_phone')->nullable();
            $table->string('vehicle_type')->nullable();
            $table->string('vehicle_number')->nullable();
            $table->integer('delivery_attempt')->default(1);
            $table->string('delivery_otp')->nullable();
            $table->timestamp('otp_generated_at')->nullable();
            $table->string('recipient_name')->nullable();
            $table->string('recipient_signature')->nullable();
            $table->string('delivery_proof_image')->nullable();
        });
    }

    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'tracking_number',
                'shipped_at',
                'estimated_delivery',
                'actual_delivery',
                'carrier',
                'carrier_tracking_url',
                'tracking_data'
            ]);
        });

        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropColumn([
                'current_latitude',
                'current_longitude',
                'location_updated_at',
                'driver_name',
                'driver_phone',
                'vehicle_type',
                'vehicle_number',
                'delivery_attempt',
                'delivery_otp',
                'otp_generated_at',
                'recipient_name',
                'recipient_signature',
                'delivery_proof_image'
            ]);
        });
    }
};