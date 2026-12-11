#!/bin/bash

cd /home/hypermar/landoranch

echo "=== Fixing Laravel Configuration ==="

# 1. Fix RouteServiceProvider
echo "1. Creating RouteServiceProvider..."
cat > app/Providers/RouteServiceProvider.php << 'ROUTEPROVIDER'
<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    public const HOME = '/home';

    public function boot(): void
    {
        \$this->configureRateLimiting();

        \$this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request \$request) {
            return Limit::perMinute(60)->by(\$request->user()?->id ?: \$request->ip());
        });
    }
}
ROUTEPROVIDER

# 2. Check Kernel.php
echo "2. Checking Kernel.php..."
if grep -q "ThrottleRequests.*api" app/Http/Kernel.php; then
    echo "   ✓ Throttle is configured in Kernel.php"
else
    echo "   ⚠️  Throttle not found, adding it..."
    sed -i "/'api' => \[/a\            \\\\Illuminate\\\\Routing\\\\Middleware\\\\ThrottleRequests::class.':api'," app/Http/Kernel.php
fi

# 3. Clear all caches
echo "3. Clearing caches..."
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

# 4. Test
echo "4. Testing API..."
curl -s https://hypermarket.co.ke/api/test 2>/dev/null && echo "   ✓ API is working!" || echo "   ✗ API still has issues"

# 5. Check logs
echo "5. Checking logs..."
tail -n 5 storage/logs/laravel.log

echo "=== Fix Complete ==="
