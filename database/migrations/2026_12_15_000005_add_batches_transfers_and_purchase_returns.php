<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('lando_purchase_items',function(Blueprint $t){$t->string('batch_number',100)->nullable();$t->date('expiry_date')->nullable();});
  Schema::create('lando_stock_batches',function(Blueprint $t){$t->id();$t->foreignId('store_id')->constrained('lando_stores')->cascadeOnDelete();$t->foreignId('product_id')->constrained('products')->cascadeOnDelete();$t->foreignId('purchase_id')->nullable()->constrained('lando_purchases')->nullOnDelete();$t->string('batch_number',100)->nullable();$t->date('expiry_date')->nullable();$t->decimal('quantity_received',14,3)->default(0);$t->decimal('quantity_remaining',14,3)->default(0);$t->decimal('unit_cost',14,2)->default(0);$t->timestamps();$t->index(['store_id','product_id','expiry_date']);});
  Schema::create('lando_stock_transfers',function(Blueprint $t){$t->id();$t->string('reference')->unique();$t->foreignId('from_store_id')->constrained('lando_stores');$t->foreignId('to_store_id')->constrained('lando_stores');$t->foreignId('created_by')->constrained('users');$t->foreignId('received_by')->nullable()->constrained('users');$t->string('status')->default('draft');$t->text('notes')->nullable();$t->timestamp('dispatched_at')->nullable();$t->timestamp('received_at')->nullable();$t->timestamps();});
  Schema::create('lando_stock_transfer_items',function(Blueprint $t){$t->id();$t->foreignId('transfer_id')->constrained('lando_stock_transfers')->cascadeOnDelete();$t->foreignId('product_id')->constrained('products');$t->decimal('quantity',14,3);$t->timestamps();});
  Schema::create('lando_purchase_returns',function(Blueprint $t){$t->id();$t->foreignId('purchase_id')->constrained('lando_purchases');$t->foreignId('product_id')->constrained('products');$t->foreignId('processed_by')->constrained('users');$t->decimal('quantity',14,3);$t->decimal('refund_amount',14,2);$t->string('reason');$t->string('status')->default('recorded');$t->timestamps();});
 }
 public function down(): void {Schema::dropIfExists('lando_purchase_returns');Schema::dropIfExists('lando_stock_transfer_items');Schema::dropIfExists('lando_stock_transfers');Schema::dropIfExists('lando_stock_batches');Schema::table('lando_purchase_items',function(Blueprint $t){$t->dropColumn(['batch_number','expiry_date']);});}
};