<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Please login.'
            ], 401);
        }

        $user = Auth::user();
        
        // Check if user has any of the required roles
        $hasRole = false;
        
        foreach ($roles as $role) {
            if (isset($user->role) && $user->role === $role) {
                $hasRole = true;
                break;
            }
        }
        
        if (!$hasRole) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied. Required role: ' . implode(', ', $roles)
            ], 403);
        }

        return $next($request);
    }
}