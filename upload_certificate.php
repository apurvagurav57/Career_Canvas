<?php
// Start session and set headers
session_start();

// Prevent any output before headers
ob_start();

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');
header('Access-Control-Allow-Credentials: true');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Disable display errors but keep logging

// Function to send JSON response
function sendJsonResponse($success, $message, $data = null) {
    // Clear any previous output
    ob_clean();
    
    $response = [
        'success' => $success,
        'message' => $message
    ];
    if ($data !== null) {
        $response['data'] = $data;
    }
    echo json_encode($response);
    exit;
}

// Log the request method and headers
error_log('Request Method: ' . $_SERVER['REQUEST_METHOD']);
error_log('Request Headers: ' . print_r(getallheaders(), true));
error_log('POST Data: ' . print_r($_POST, true));
error_log('FILES Data: ' . print_r($_FILES, true));
error_log('Session Data: ' . print_r($_SESSION, true));

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'Invalid request method: ' . $_SERVER['REQUEST_METHOD']);
}

try {
    // Check if database connection exists
    if (!isset($pdo)) {
        require_once __DIR__ . '/config/database.php';
        if (!isset($pdo)) {
            throw new Exception('Database connection failed');
        }
    }

    // Get form data
    $blockId = $_POST['blockId'] ?? null;
    $type = $_POST['type'] ?? null;
    $title = $_POST['title'] ?? null;
    $userId = $_SESSION['user_id'] ?? null;

    if (!$userId) {
        sendJsonResponse(false, 'User not authenticated');
    }

    if (!$blockId || !$type || !$title) {
        sendJsonResponse(false, 'Missing required fields');
    }

    // Handle file upload
    if (!isset($_FILES['certificate'])) {
        sendJsonResponse(false, 'No file uploaded');
    }

    $file = $_FILES['certificate'];
    
    // Debug file information
    error_log('File upload details: ' . print_r($file, true));

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessage = match($file['error']) {
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload',
            default => 'Unknown upload error'
        };
        sendJsonResponse(false, $errorMessage);
    }

    // Create upload directory with full path
    $uploadDir = __DIR__ . '/uploads/certificates/';
    if (!file_exists($uploadDir)) {
        if (!mkdir($uploadDir, 0777, true)) {
            error_log('Failed to create directory: ' . $uploadDir);
            sendJsonResponse(false, 'Failed to create upload directory');
        }
    }

    // Check directory permissions
    if (!is_writable($uploadDir)) {
        error_log('Directory not writable: ' . $uploadDir);
        sendJsonResponse(false, 'Upload directory is not writable');
    }

    // Generate unique filename
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($fileExtension !== 'pdf') {
        sendJsonResponse(false, 'Only PDF files are allowed.');
    }
    
    $fileName = time() . '_' . uniqid() . '.pdf';
    $targetPath = $uploadDir . $fileName;
    
    // Validate file type
    $fileType = mime_content_type($file['tmp_name']);
    if ($fileType !== 'application/pdf') {
        sendJsonResponse(false, 'Only PDF files are allowed.');
    }

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        $error = error_get_last();
        error_log('Failed to move uploaded file: ' . print_r($error, true));
        sendJsonResponse(false, 'Failed to save file: ' . ($error['message'] ?? 'Unknown error'));
    }

    // Store relative path in database
    $relativePath = 'uploads/certificates/' . $fileName;

    try {
        // Store in database
        $stmt = $pdo->prepare("INSERT INTO certificates (user_id, block_id, type, title, file_path, upload_date) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$userId, $blockId, $type, $title, $relativePath]);

        // Update completed tasks in user_progress
        $stmt = $pdo->prepare("INSERT INTO user_progress (user_id, task_id, completed_date) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE completed_date = NOW()");
        $stmt->execute([$userId, $blockId]);

        sendJsonResponse(true, 'Certificate uploaded successfully', [
            'filePath' => $relativePath
        ]);
    } catch (PDOException $e) {
        error_log('Database error: ' . $e->getMessage());
        sendJsonResponse(false, 'Database error: ' . $e->getMessage());
    }

} catch (Exception $e) {
    error_log('Upload error: ' . $e->getMessage());
    sendJsonResponse(false, 'Server error: ' . $e->getMessage());
}
?> 