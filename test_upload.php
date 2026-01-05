<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
session_start();

// Set headers
header('Content-Type: application/json');

// Log request information
error_log('Request Method: ' . $_SERVER['REQUEST_METHOD']);
error_log('Request URI: ' . $_SERVER['REQUEST_URI']);
error_log('Script Name: ' . $_SERVER['SCRIPT_NAME']);
error_log('PHP Self: ' . $_SERVER['PHP_SELF']);

// Check if file was uploaded
if (isset($_FILES['certificate'])) {
    $file = $_FILES['certificate'];
    error_log('File upload details: ' . print_r($file, true));
    
    // Create upload directory if it doesn't exist
    $uploadDir = __DIR__ . '/uploads/certificates/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Generate unique filename
    $fileName = time() . '_' . uniqid() . '.pdf';
    $targetPath = $uploadDir . $fileName;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        echo json_encode([
            'success' => true,
            'message' => 'File uploaded successfully',
            'path' => $targetPath
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to move uploaded file'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'No file uploaded'
    ]);
}
?> 