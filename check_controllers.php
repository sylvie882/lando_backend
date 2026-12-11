<?php

require __DIR__.'/vendor/autoload.php';

$controllers = [
    'AuthController',
    'ProductController',
    'CategoryController',
    'CartController',
    'OrderController',
    'PaymentController',
    'DeliveryController',
    'AddressController',
    'UserController',
    'ReviewController',
    'PromotionController',
    'SubscriptionController',
    'WishlistController',
    'SupportController',
    'AdminController',
    'NotificationController',
    'BannerController',
];

echo "Checking if controllers exist...\n\n";

foreach ($controllers as $controller) {
    $class = "App\\Http\\Controllers\\Api\\{$controller}";
    if (class_exists($class)) {
        echo "✓ $controller exists\n";
        
        // Check if file has syntax errors
        $file = __DIR__ . "/app/Http/Controllers/Api/{$controller}.php";
        if (file_exists($file)) {
            $output = shell_exec("php -l " . escapeshellarg($file) . " 2>&1");
            if (strpos($output, 'No syntax errors detected') === false) {
                echo "  ⚠ Syntax error in $controller.php\n";
                echo "  $output\n";
            }
        }
    } else {
        echo "✗ $controller - MISSING\n";
        
        // Check if file exists but class doesn't
        $file = __DIR__ . "/app/Http/Controllers/Api/{$controller}.php";
        if (file_exists($file)) {
            echo "  File exists but class not found. Checking syntax...\n";
            $output = shell_exec("php -l " . escapeshellarg($file) . " 2>&1");
            echo "  $output\n";
            
            // Show first few lines of file
            echo "  First 5 lines of file:\n";
            $lines = file($file);
            for ($i = 0; $i < min(5, count($lines)); $i++) {
                echo "    " . $lines[$i];
            }
        }
    }
}
