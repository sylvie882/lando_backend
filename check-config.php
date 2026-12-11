<?php
echo "<h1>Current PHP Configuration</h1>";

// Check all relevant settings
$settings = [
    'upload_max_filesize',
    'post_max_size',
    'max_file_uploads',
    'memory_limit',
    'max_execution_time',
    'max_input_time',
    'upload_tmp_dir',
    'file_uploads',
    'max_input_vars',
    'post_max_size',
    'enable_post_data_reading',
];

foreach ($settings as $setting) {
    $value = ini_get($setting);
    echo "<b>$setting:</b> " . htmlspecialchars($value) . "<br>";
}

echo "<hr><h2>Server Info</h2>";
echo "PHP_SAPI: " . PHP_SAPI . "<br>";
echo "Server Software: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'N/A') . "<br>";

echo "<hr><h2>Test Form</h2>";
echo '<form method="POST" enctype="multipart/form-data">
    <input type="file" name="test_file">
    <button type="submit">Upload Test File (select any file)</button>
</form>';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>Upload Result:</h3>";
    echo "<pre>";
    print_r($_FILES);
    echo "</pre>";
    
    if (isset($_FILES['test_file'])) {
        $error = $_FILES['test_file']['error'];
        $errorMessages = [
            UPLOAD_ERR_OK => 'Success',
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize (' . ini_get('upload_max_filesize') . ')',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds POST_MAX_SIZE',
            UPLOAD_ERR_PARTIAL => 'File only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temp directory',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write to disk',
            UPLOAD_ERR_EXTENSION => 'PHP extension stopped upload',
        ];
        
        echo "Error: " . ($errorMessages[$error] ?? "Unknown error $error") . "<br>";
        echo "File size: " . $_FILES['test_file']['size'] . " bytes<br>";
        echo "Temp file exists: " . (file_exists($_FILES['test_file']['tmp_name']) ? 'YES' : 'NO') . "<br>";
    }
}