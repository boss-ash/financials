<?php
session_start();

// Include database configuration
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && 
           !empty($_SESSION['user_id']) && 
           isset($_SESSION['username']) && 
           !empty($_SESSION['username']);
}

// Redirect to login if not authenticated
function requireAuth() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

// Get current user data
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'first_name' => $_SESSION['first_name'] ?? '',
        'last_name' => $_SESSION['last_name'] ?? '',
        'role' => $_SESSION['role'] ?? 'user'
    ];
}

// Log user activity
function logActivity($action, $details = '', $ip_address = null) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $ip_address = $ip_address ?: ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    
    try {
        // Check if Database class exists
        if (!class_exists('Database')) {
            error_log("Database class not found in logActivity");
            return false;
        }
        
        $database = new Database();
        $db = $database->getConnection();
        
        if (!$db) {
            error_log("Database connection failed in logActivity");
            return false;
        }
        
        $query = "INSERT INTO activity_logs (action, details, user_id, ip_address) VALUES (?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute([$action, $details, $_SESSION['user_id'], $ip_address]);
        
        return true;
    } catch (Exception $e) {
        error_log("Activity logging error: " . $e->getMessage());
        return false;
    }
}

// Sanitize input
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Generate CSRF token
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Debug function to check session data (remove in production)
function debugSession() {
    if (isset($_GET['debug']) && $_GET['debug'] === 'session') {
        echo "<pre>Session Data:\n";
        print_r($_SESSION);
        echo "</pre>";
        exit();
    }
}
?>
