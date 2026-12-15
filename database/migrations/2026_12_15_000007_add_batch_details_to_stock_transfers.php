<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::table('lando_stock_transfer_items',function(Blueprint $t){$t->json('batch_details')->nullable();});}
 public function down(): void {Schema::table('lando_stock_transfer_items',function(Blueprint $t){$t->dropColumn('batch_details');});}
};