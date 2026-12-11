<?php
echo "DOCUMENT_ROOT: " . $_SERVER['DOCUMENT_ROOT'] . "\n";
echo "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "\n";
$testFile = $_SERVER['DOCUMENT_ROOT'] . '/storage/banners/banner-1766927173-69512b452b325.png';
echo "Test file path: " . $testFile . "\n";
echo "File exists: " . (file_exists($testFile) ? 'Yes' : 'No') . "\n";
echo "Real path: " . realpath($testFile) . "\n";
?>
