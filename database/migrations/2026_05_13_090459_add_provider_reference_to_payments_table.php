<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddProviderReferenceToPaymentsTable extends Migration
{
    public function up()
    {
        Schema::table('payments', function (Blueprint $table) {
            // Add missing columns
            if (!Schema::hasColumn('payments', 'provider_reference')) {
                $table->string('provider_reference')->nullable()->after('payment_details');
            }
            if (!Schema::hasColumn('payments', 'payment_response')) {
                $table->json('payment_response')->nullable()->after('provider_reference');
            }
            if (!Schema::hasColumn('payments', 'error_message')) {
                $table->text('error_message')->nullable()->after('payment_response');
            }
            
            // Add indexes
            $table->index('provider_reference');
            $table->index('status');
        });
    }

    public function down()
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['provider_reference', 'payment_response', 'error_message']);
        });
    }
}