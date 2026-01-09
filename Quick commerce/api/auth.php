<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'register':
        registerUser();
        break;
    case 'login':
        loginUser();
        break;
    case 'logout':
        logoutUser();
        break;
    case 'forgot_password':
        forgotPassword();
        break;
    case 'reset_password':
        resetPassword();
        break;
    case 'check_auth':
        checkAuth();
        break;
    default:
        sendJsonResponse(['error' => 'Invalid action'], 400);
}

function registerUser() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['name']) || !isset($data['email']) || !isset($data['password'])) {
        sendJsonResponse(['error' => 'Missing required fields'], 400);
    }
    
    $name = cleanInput($data['name']);
    $email = cleanInput($data['email']);
    $password = $data['password'];
    
    // Validate inputs
    if (empty($name) || empty($email) || empty($password)) {
        sendJsonResponse(['error' => 'All fields are required'], 400);
    }
    
    if (!validateEmail($email)) {
        sendJsonResponse(['error' => 'Invalid email address'], 400);
    }
    
    if (strlen($password) < 6) {
        sendJsonResponse(['error' => 'Password must be at least 6 characters'], 400);
    }
    
    try {
        // Check if email already exists
        $query = "SELECT id FROM users WHERE email = :email";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            sendJsonResponse(['error' => 'Email already registered'], 400);
        }
        
        // Insert new user
        $passwordHash = hashPassword($password);
        $query = "INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :password_hash)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password_hash', $passwordHash);
        
        if ($stmt->execute()) {
            $userId = $conn->lastInsertId();
            
            // Start session
            startSecureSession();
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            
            // Log activity
            logActivity($userId, 'user_registered', "New user registration: $email");
            
            sendJsonResponse([
                'success' => true,
                'message' => 'Registration successful',
                'user' => [
                    'id' => $userId,
                    'name' => $name,
                    'email' => $email
                ]
            ]);
        } else {
            sendJsonResponse(['error' => 'Registration failed'], 500);
        }
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function loginUser() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['email']) || !isset($data['password'])) {
        sendJsonResponse(['error' => 'Email and password are required'], 400);
    }
    
    $email = cleanInput($data['email']);
    $password = $data['password'];
    
    try {
        $query = "SELECT id, name, email, password_hash, is_blocked FROM users WHERE email = :email";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            sendJsonResponse(['error' => 'Invalid credentials'], 401);
        }
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user['is_blocked']) {
            sendJsonResponse(['error' => 'Account is blocked'], 403);
        }
        
        if (!verifyPassword($password, $user['password_hash'])) {
            sendJsonResponse(['error' => 'Invalid credentials'], 401);
        }
        
        // Start session
        startSecureSession();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        
        // Log activity
        logActivity($user['id'], 'user_login', "User login: $email");
        
        sendJsonResponse([
            'success' => true,
            'message' => 'Login successful',
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email']
            ]
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function logoutUser() {
    if (isLoggedIn()) {
        logActivity(getCurrentUserId(), 'user_logout', 'User logged out');
    }
    
    startSecureSession();
    session_destroy();
    
    sendJsonResponse(['success' => true, 'message' => 'Logged out successfully']);
}

function forgotPassword() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['email'])) {
        sendJsonResponse(['error' => 'Email is required'], 400);
    }
    
    $email = cleanInput($data['email']);
    
    if (!validateEmail($email)) {
        sendJsonResponse(['error' => 'Invalid email address'], 400);
    }
    
    try {
        $query = "SELECT id, name FROM users WHERE email = :email";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            sendJsonResponse(['error' => 'Email not found'], 404);
        }
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $resetToken = generateRandomString(32);
        $expiryTime = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Store reset token (you might want to create a separate table for this)
        $query = "UPDATE users SET reset_token = :reset_token, reset_token_expiry = :expiry WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':reset_token', $resetToken);
        $stmt->bindParam(':expiry', $expiryTime);
        $stmt->bindParam(':id', $user['id']);
        
        if ($stmt->execute()) {
            // Send reset email (implement email sending)
            $resetLink = SITE_URL . "reset-password.php?token=$resetToken";
            
            sendJsonResponse([
                'success' => true,
                'message' => 'Password reset link sent to your email'
            ]);
        } else {
            sendJsonResponse(['error' => 'Failed to generate reset link'], 500);
        }
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function resetPassword() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['token']) || !isset($data['password'])) {
        sendJsonResponse(['error' => 'Token and password are required'], 400);
    }
    
    $token = cleanInput($data['token']);
    $password = $data['password'];
    
    if (strlen($password) < 6) {
        sendJsonResponse(['error' => 'Password must be at least 6 characters'], 400);
    }
    
    try {
        $query = "SELECT id FROM users WHERE reset_token = :token AND reset_token_expiry > NOW()";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            sendJsonResponse(['error' => 'Invalid or expired token'], 400);
        }
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $passwordHash = hashPassword($password);
        
        $query = "UPDATE users SET password_hash = :password_hash, reset_token = NULL, reset_token_expiry = NULL WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':password_hash', $passwordHash);
        $stmt->bindParam(':id', $user['id']);
        
        if ($stmt->execute()) {
            logActivity($user['id'], 'password_reset', 'Password reset successful');
            
            sendJsonResponse([
                'success' => true,
                'message' => 'Password reset successful'
            ]);
        } else {
            sendJsonResponse(['error' => 'Password reset failed'], 500);
        }
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function checkAuth() {
    if (isLoggedIn()) {
        $db = new Database();
        $conn = $db->getConnection();
        
        try {
            $query = "SELECT id, name, email, avatar FROM users WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':id', $_SESSION['user_id']);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            sendJsonResponse([
                'success' => true,
                'authenticated' => true,
                'user' => $user
            ]);
        } catch(PDOException $e) {
            sendJsonResponse(['error' => 'Database error'], 500);
        }
    } else {
        sendJsonResponse([
            'success' => true,
            'authenticated' => false
        ]);
    }
}
?>
