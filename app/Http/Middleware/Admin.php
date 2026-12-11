<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Admin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Check if user is authenticated
        if (!$request->user()) {
            return response()->json([
                'message' => 'Unauthenticated',
                'redirect_to' => '/admin/login'
            ], 401);
        }

        // Check if user is admin
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'Unauthorized. Admin access required.',
                'user_role' => $request->user()->role,
                'hint' => 'You need admin privileges to access this resource'
            ], 403);
        }

        // Check if admin account is active
        if (!$request->user()->is_active) {
            return response()->json([
                'message' => 'Account is deactivated',
                'details' => 'Please contact system administrator'
            ], 403);
        }

        return $next($request);
    }
}