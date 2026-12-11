<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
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
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Please login.'
            ], 401);
        }

        $user = Auth::user();
        
        // Check if user has admin role
        // Check multiple possibilities for admin status
        $isAdmin = false;
        
        if (isset($user->role) && $user->role === 'admin') {
            $isAdmin = true;
        } elseif (isset($user->is_admin) && $user->is_admin) {
            $isAdmin = true;
        } elseif (method_exists($user, 'isAdmin') && $user->isAdmin()) {
            $isAdmin = true;
        }
        
        if (!$isAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied. Admin privileges required.'
            ], 403);
        }

        return $next($request);
    }
}