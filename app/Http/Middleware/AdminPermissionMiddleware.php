<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminPermissionMiddleware
{
    private function permissionFor(Request $request): string
    {
        $path = trim(preg_replace('#^api/admin/?#', '', $request->path()), '/');
        $segment = explode('/', $path)[0] ?? '';
        return match ($segment) {
            '' , 'dashboard' => 'dashboard.view',
            'analytics' => 'reports.view',
            'users', 'delivery-staff' => 'staff.manage',
            'products', 'categories' => 'products.manage',
            'orders' => 'sales.view',
            'customers' => 'customers.manage',
            'deliveries' => 'deliveries.manage',
            'banners', 'promotions' => 'marketing.manage',
            'reviews' => 'reviews.manage',
            'support' => 'support.manage',
            'payments' => 'finance.view',
            'store', 'system-info', 'clear-cache' => 'settings.manage',
            default => 'dashboard.view',
        };
    }

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $permission = $this->permissionFor($request);
        if ($permission === 'staff.manage' && !in_array($user?->role, ['admin', 'superadmin', 'super_admin'], true)) {
            return response()->json(['success' => false, 'message' => 'Only admins can manage staff accounts.'], 403);
        }
        if (!$user || !$user->hasAdminPermission($permission)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to access this supermarket module.',
                'required_permission' => $permission,
            ], 403);
        }
        return $next($request);
    }
}
