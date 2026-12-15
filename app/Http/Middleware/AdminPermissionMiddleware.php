<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class AdminPermissionMiddleware {
 private function permissionFor(Request $r): string {
  $p=trim(preg_replace('#^api/admin/?#','',$r->path()),'/');$s=explode('/',$p)[0]??'';
  return match($s){'' ,'dashboard'=>'dashboard.view','analytics','reports'=>'reports.view','users','staff','delivery-staff'=>'staff.manage','products','categories','inventory'=>'products.manage','pos','transactions'=>'pos.access','sales','orders','returns'=>'sales.view','customers'=>'customers.manage','purchases','suppliers'=>'purchases.manage','expenses'=>'expenses.manage','banking'=>'banking.view','deliveries'=>'deliveries.manage','banners','promotions'=>'marketing.manage','reviews'=>'reviews.manage','support'=>'support.manage','payments'=>'finance.view','store','stores','system-info','clear-cache'=>'settings.manage',default=>'settings.manage'};
 }
 public function handle(Request $r,Closure $next){$u=$r->user();if(!$u||!$u->hasAdminPermission($this->permissionFor($r)))return response()->json(['success'=>false,'message'=>'You do not have permission to access this supermarket module.'],403);return $next($r);}
}