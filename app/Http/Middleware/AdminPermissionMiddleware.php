<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class AdminPermissionMiddleware {
 private function permissionFor(Request $r): string {
  $p=trim(preg_replace('#^api/admin/?#','',$r->path()),'/');$s=explode('/',$p)[0]??'';
  if($s==='stores' && $r->isMethod('GET')) return 'dashboard.view'; return match($s){'' ,'dashboard'=>'dashboard.view','analytics','reports'=>'reports.view','users','staff','delivery-staff'=>'staff.manage','products','categories'=>'products.manage','inventory'=>'inventory.manage','pos'=>'pos.access','transactions'=>'transactions.view','sales','orders','returns'=>'sales.view','customers'=>'customers.manage','purchases'=>'purchases.manage','suppliers'=>'suppliers.manage','expenses'=>'expenses.manage','cash-session'=>'pos.access','credit'=>'customers.manage','banking'=>'banking.view','supermarket'=>'dashboard.view','deliveries'=>'deliveries.manage','banners','promotions'=>'marketing.manage','reviews'=>'reviews.manage','support'=>'support.manage','payments'=>'finance.view','store','stores','system-info','clear-cache'=>'settings.manage',default=>'settings.manage'};
 }
 public function handle(Request $r,Closure $next){$u=$r->user();$permission=$this->permissionFor($r);if($permission==='staff.manage'&&!in_array($u?->role,['admin','superadmin','super_admin'],true))return response()->json(['success'=>false,'message'=>'Only admins can manage staff accounts.'],403);if(!$u||!$u->hasAdminPermission($permission))return response()->json(['success'=>false,'message'=>'You do not have permission to access this supermarket module.'],403);return $next($r);}
}