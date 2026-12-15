<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('users',function(Blueprint $t){$t->json('admin_store_ids')->nullable()->after('admin_permissions');});
  Schema::table('lando_sales',function(Blueprint $t){$t->decimal('balance_due',14,2)->default(0)->after('amount_paid');});
  Schema::create('lando_purchase_payments',function(Blueprint $t){$t->id();$t->foreignId('purchase_id')->constrained('lando_purchases')->cascadeOnDelete();$t->foreignId('created_by')->constrained('users');$t->decimal('amount',14,2);$t->string('method');$t->string('reference')->nullable();$t->date('paid_at');$t->timestamps();});
  Schema::create('lando_sale_payments',function(Blueprint $t){$t->id();$t->foreignId('sale_id')->constrained('lando_sales')->cascadeOnDelete();$t->foreignId('received_by')->constrained('users');$t->decimal('amount',14,2);$t->string('method');$t->string('reference')->nullable();$t->date('paid_at');$t->timestamps();});
  Schema::create('lando_cash_sessions',function(Blueprint $t){$t->id();$t->foreignId('store_id')->constrained('lando_stores');$t->foreignId('cashier_id')->constrained('users');$t->decimal('opening_float',14,2)->default(0);$t->decimal('expected_cash',14,2)->default(0);$t->decimal('counted_cash',14,2)->nullable();$t->decimal('variance',14,2)->nullable();$t->string('status')->default('open');$t->timestamp('opened_at');$t->timestamp('closed_at')->nullable();$t->text('notes')->nullable();$t->timestamps();$t->index(['store_id','cashier_id','status']);});
 }
 public function down(): void {
  Schema::dropIfExists('lando_cash_sessions');Schema::dropIfExists('lando_sale_payments');Schema::dropIfExists('lando_purchase_payments');
  Schema::table('lando_sales',function(Blueprint $t){$t->dropColumn('balance_due');});
  Schema::table('users',function(Blueprint $t){$t->dropColumn('admin_store_ids');});
 }
};