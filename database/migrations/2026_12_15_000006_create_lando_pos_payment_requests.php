<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::create('lando_pos_payment_requests',function(Blueprint $t){$t->id();$t->foreignId('store_id')->constrained('lando_stores');$t->foreignId('cashier_id')->constrained('users');$t->string('reference')->unique();$t->string('phone',20);$t->decimal('amount',14,2);$t->string('checkout_request_id')->nullable()->unique();$t->string('merchant_request_id')->nullable();$t->string('mpesa_receipt',40)->nullable();$t->string('status')->default('pending');$t->text('result_description')->nullable();$t->timestamp('expires_at')->nullable();$t->timestamps();});}
 public function down(): void {Schema::dropIfExists('lando_pos_payment_requests');}
};