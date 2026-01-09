<?php
require_once 'config/database.php';
require_once 'config/settings.php';

// Start secure session
function startSecureSession() {
    if (session_status() == PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', 1);
        ini_set('session.use_strict_mode', 1);
        session_start();
    }
}

// Generate CSRF token
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Clean input data
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Generate random string
function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

// Hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Send JSON response
function sendJsonResponse($data, $statusCode = 200) {
    header('Content-Type: application/json');
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

// Check if user is logged in
function isLoggedIn() {
    startSecureSession();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Check if admin is logged in
function isAdminLoggedIn() {
    startSecureSession();
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

// Get current user ID
function getCurrentUserId() {
    return isLoggedIn() ? $_SESSION['user_id'] : null;
}

// Get current admin ID
function getCurrentAdminId() {
    return isAdminLoggedIn() ? $_SESSION['admin_id'] : null;
}

// Redirect to URL
function redirect($url) {
    header("Location: $url");
    exit;
}

// Format price with currency
function formatPrice($price) {
    return CURRENCY . ' ' . number_format($price, 2);
}

// Generate slug from string
function generateSlug($string) {
    $slug = strtolower($string);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug;
}

// Upload file
function uploadFile($file, $uploadPath, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'zip', 'doc', 'docx']) {
    $fileName = basename($file['name']);
    $fileSize = $file['size'];
    $fileTmp = $file['tmp_name'];
    $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    
    // Check file size
    if ($fileSize > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File size exceeds maximum limit'];
    }
    
    // Check file type
    if (!in_array($fileType, $allowedTypes)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }
    
    // Generate unique filename
    $newFileName = generateRandomString(16) . '.' . $fileType;
    $uploadFilePath = $uploadPath . $newFileName;
    
    if (move_uploaded_file($fileTmp, $uploadFilePath)) {
        return ['success' => true, 'filename' => $newFileName, 'path' => $uploadFilePath];
    } else {
        return ['success' => false, 'message' => 'File upload failed'];
    }
}

// Send email
function sendEmail($to, $subject, $message, $from = null) {
    $headers = "From: " . ($from ?? 'noreply@ybt.digital') . "\r\n";
    $headers .= "Reply-To: " . ($from ?? 'noreply@ybt.digital') . "\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($to, $subject, $message, $headers);
}

// Log activity
function logActivity($userId, $action, $details = '') {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) 
                  VALUES (:user_id, :action, :details, :ip_address, :user_agent)";
        $stmt = $conn->prepare($query);
        
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':action', $action);
        $stmt->bindParam(':details', $details);
        $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
        $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);
        
        $stmt->execute();
    } catch(PDOException $e) {
        error_log("Activity log error: " . $e->getMessage());
    }
}

// Pagination helper
function getPagination($totalItems, $itemsPerPage, $currentPage) {
    $totalPages = ceil($totalItems / $itemsPerPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $itemsPerPage;
    
    return [
        'total_items' => $totalItems,
        'items_per_page' => $itemsPerPage,
        'total_pages' => $totalPages,
        'current_page' => $currentPage,
        'offset' => $offset,
        'has_next' => $currentPage < $totalPages,
        'has_prev' => $currentPage > 1
    ];
}

// Get site setting
function getSetting($key, $default = null) {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT value FROM settings WHERE key_name = :key_name";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':key_name', $key);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['value'] : $default;
    } catch(PDOException $e) {
        return $default;
    }
}

// Update site setting
function updateSetting($key, $value) {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "INSERT INTO settings (key_name, value) VALUES (:key_name, :value)
                  ON DUPLICATE KEY UPDATE value = :value, updated_at = CURRENT_TIMESTAMP";
        $stmt = $conn->prepare($query);
        
        $stmt->bindParam(':key_name', $key);
        $stmt->bindParam(':value', $value);
        
        return $stmt->execute();
    } catch(PDOException $e) {
        return false;
    }
}
?>
