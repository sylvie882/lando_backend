<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "=== DEBUGGING REAL ROUTES FILE ===\n\n";

// Load the real routes file
$file = __DIR__ . '/routes/api.php';
$content = file_get_contents($file);

echo "1. Real file loaded: " . strlen($content) . " bytes, " . substr_count($content, "\n") . " lines\n";

// Load app
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

try {
    $kernel->bootstrap();
    echo "2. App bootstrapped ✓\n";
} catch (Exception $e) {
    echo "2. Bootstrap failed: " . $e->getMessage() . "\n";
    exit;
}

$router = $app->make('router');

// Count routes before
$before = count($router->getRoutes()->getRoutes());
echo "3. Routes before loading: $before (these are Passport/Sanctum routes)\n";

// Now try to include the routes file
echo "\n4. Loading routes/api.php...\n";
ob_start();
try {
    include $file;
    $output = ob_get_clean();
    echo "   ✓ File included without throwing exceptions\n";
    
    if (!empty($output)) {
        echo "   Output captured: " . trim($output) . "\n";
    }
} catch (ParseError $e) {
    ob_end_clean();
    echo "   ✗ PARSE ERROR: " . $e->getMessage() . "\n";
    echo "   Line " . $e->getLine() . "\n";
    
    // Show the problematic line
    $lines = file($file);
    $lineNum = $e->getLine() - 1;
    echo "   Problematic line " . ($lineNum + 1) . ": " . trim($lines[$lineNum]) . "\n";
    
    // Show context
    echo "   Context:\n";
    $start = max(0, $lineNum - 2);
    $end = min(count($lines) - 1, $lineNum + 2);
    for ($i = $start; $i <= $end; $i++) {
        echo "   " . ($i + 1) . ": " . $lines[$i];
    }
    exit;
} catch (Error $e) {
    ob_end_clean();
    echo "   ✗ ERROR: " . $e->getMessage() . "\n";
    echo "   File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "   Trace: " . $e->getTraceAsString() . "\n";
    exit;
} catch (Exception $e) {
    ob_end_clean();
    echo "   ✗ EXCEPTION: " . $e->getMessage() . "\n";
    exit;
}

$after = count($router->getRoutes()->getRoutes());
echo "\n5. Routes after loading: $after\n";
echo "   Routes added from routes/api.php: " . ($after - $before) . "\n";

if ($after == $before) {
    echo "\n⚠️  WARNING: No routes were added from routes/api.php!\n";
    echo "   This means the file loaded but didn't register any routes.\n";
    echo "   Possible reasons:\n";
    echo "   - Controllers have fatal errors\n";
    echo "   - RouteServiceProvider not loading routes correctly\n";
    echo "   - Middleware issues preventing route registration\n";
}

// List all routes
echo "\n6. All registered routes:\n";
echo "=========================\n";
$routes = $router->getRoutes()->getRoutes();
foreach ($routes as $route) {
    echo "- " . $route->uri() . " (" . implode('|', $route->methods()) . ")\n";
}
