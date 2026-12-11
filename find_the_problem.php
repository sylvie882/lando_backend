<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "=== FINDING THE ROUTE LOADING PROBLEM ===\n\n";

// Load the routes file content
$file = __DIR__ . '/routes/api.php';
$content = file_get_contents($file);

echo "1. File loaded: " . strlen($content) . " bytes\n";

// Check for common issues
echo "\n2. Checking for common issues:\n";

// Check for unclosed comments
if (substr_count($content, '/*') != substr_count($content, '*/')) {
    echo "   ⚠️  Unclosed multi-line comment\n";
}

// Check for unmatched brackets
$openBraces = substr_count($content, '{');
$closeBraces = substr_count($content, '}');
echo "   Braces: {$openBraces} opening, {$closeBraces} closing ";
if ($openBraces != $closeBraces) {
    echo "⚠️  UNMATCHED!\n";
} else {
    echo "✓ OK\n";
}

// Check for unmatched parentheses
$openParen = substr_count($content, '(');
$closeParen = substr_count($content, ')');
echo "   Parentheses: {$openParen} opening, {$closeParen} closing ";
if ($openParen != $closeParen) {
    echo "⚠️  UNMATCHED!\n";
} else {
    echo "✓ OK\n";
}

// Try to parse the file
echo "\n3. Attempting to parse the file with token_get_all()...\n";
try {
    $tokens = token_get_all($content);
    echo "   ✓ File parsed successfully with " . count($tokens) . " tokens\n";
} catch (ParseError $e) {
    echo "   ✗ Parse error: " . $e->getMessage() . "\n";
    echo "   Line: " . $e->getLine() . "\n";
    exit;
}

// Try to require the file
echo "\n4. Attempting to require the file...\n";

// First, let's test if we can create a simple app instance
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

try {
    $kernel->bootstrap();
    echo "   ✓ App bootstrapped\n";
} catch (Exception $e) {
    echo "   ✗ Bootstrap failed: " . $e->getMessage() . "\n";
    exit;
}

$router = $app->make('router');

// Count routes before
$before = count($router->getRoutes()->getRoutes());
echo "   Routes before loading: $before\n";

// Now try to include the routes file
echo "\n5. Including routes/api.php...\n";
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
    echo "   ✗ ParseError: " . $e->getMessage() . "\n";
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
} catch (Error $e) {
    ob_end_clean();
    echo "   ✗ Error: " . $e->getMessage() . "\n";
    echo "   File: " . $e->getFile() . ":" . $e->getLine() . "\n";
} catch (Exception $e) {
    ob_end_clean();
    echo "   ✗ Exception: " . $e->getMessage() . "\n";
}

$after = count($router->getRoutes()->getRoutes());
echo "\n6. Routes after loading: $after\n";
echo "   Routes added: " . ($after - $before) . "\n";

// List all routes
echo "\n7. All registered routes:\n";
$routes = $router->getRoutes()->getRoutes();
foreach ($routes as $route) {
    echo "   - " . $route->uri() . "\n";
}
