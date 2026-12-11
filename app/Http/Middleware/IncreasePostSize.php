<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class IncreasePostSize
{
    public function handle(Request $request, Closure $next)
    {
        // Set higher limits for file uploads
        ini_set('upload_max_filesize', '100M');
        ini_set('post_max_size', '100M');
        ini_set('max_execution_time', '300');
        ini_set('max_input_time', '300');
        ini_set('memory_limit', '512M');
        
        return $next($request);
    }
}