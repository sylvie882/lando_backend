<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminAccessMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }
        if (!$user->is_active || !$user->isAdminPanelUser()) {
            return response()->json(['success' => false, 'message' => 'Admin or staff access required'], 403);
        }
        return $next($request);
    }
}
