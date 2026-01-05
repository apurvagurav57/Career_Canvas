<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>File Path Tests</h2>";

// Test current directory
echo "<p>Current directory: " . __DIR__ . "</p>";

// Test upload directory
$uploadDir = __DIR__ . '/uploads/certificates/';
echo "<p>Upload directory: " . $uploadDir . "</p>";
echo "<p>Upload directory exists: " . (file_exists($uploadDir) ? 'Yes' : 'No') . "</p>";
if (file_exists($uploadDir)) {
    echo "<p>Upload directory is writable: " . (is_writable($uploadDir) ? 'Yes' : 'No') . "</p>";
}

// Test database file
$dbFile = __DIR__ . '/config/database.php';
echo "<p>Database config file: " . $dbFile . "</p>";
echo "<p>Database config exists: " . (file_exists($dbFile) ? 'Yes' : 'No') . "</p>";

// Test upload_certificate.php
$uploadFile = __DIR__ . '/upload_certificate.php';
echo "<p>Upload handler file: " . $uploadFile . "</p>";
echo "<p>Upload handler exists: " . (file_exists($uploadFile) ? 'Yes' : 'No') . "</p>";

// Test database connection
try {
    require_once $dbFile;
    echo "<p>Database connection: Success</p>";
} catch (Exception $e) {
    echo "<p>Database connection: Failed - " . $e->getMessage() . "</p>";
}
?> 