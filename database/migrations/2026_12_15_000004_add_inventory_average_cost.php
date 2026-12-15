<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
  Schema::table('lando_store_inventory',function(Blueprint $t){$t->decimal('average_cost',14,4)->default(0)->after('min_stock_quantity');});
  foreach(DB::table('products')->get(['id','attributes']) as $p){$a=is_array($p->attributes)?$p->attributes:json_decode($p->attributes??'{}',true);$cost=(float)($a['cost_price']??0);if($cost>0)DB::table('lando_store_inventory')->where('product_id',$p->id)->update(['average_cost'=>$cost]);}
 }
 public function down(): void {Schema::table('lando_store_inventory',function(Blueprint $t){$t->dropColumn('average_cost');});}
};