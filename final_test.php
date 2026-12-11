<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$router = $app->make('router');

echo "Total routes via code: " . count($router->getRoutes()->getRoutes()) . "\n";

// Count your custom routes (excluding Passport/Sanctum)
$customRoutes = 0;
foreach ($router->getRoutes()->getRoutes() as $route) {
    $uri = $route->uri();
    if (!str_starts_with($uri, 'oauth/') && 
        !str_starts_with($uri, 'sanctum/') && 
        $uri !== 'storage/{path}') {
        $customRoutes++;
    }
}

echo "Your custom routes: $customRoutes\n";
echo "Passport/Sanctum routes: " . (count($router->getRoutes()->getRoutes()) - $customRoutes) . "\n";

// List first 10 custom routes
echo "\nFirst 10 custom routes:\n";
$count = 0;
foreach ($router->getRoutes()->getRoutes() as $route) {
    $uri = $route->uri();
    if (!str_starts_with($uri, 'oauth/') && 
        !str_starts_with($uri, 'sanctum/') && 
        $uri !== 'storage/{path}') {
        echo "- $uri\n";
        $count++;
        if ($count >= 10) break;
    }
}
