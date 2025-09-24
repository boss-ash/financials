<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$token = sanitizeInput($input['token'] ?? '');
$password = $input['password'] ?? '';
$confirm_password = $input['confirm_password'] ?? '';

if (empty($token) || empty($password) || empty($confirm_password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters long']);
    exit();
}

if ($password !== $confirm_password) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Validate token
    $query = "SELECT email FROM password_resets WHERE token = ? AND expires_at > NOW() AND used = 0";
    $stmt = $db->prepare($query);
    $stmt->execute([$token]);
    
    if ($reset = $stmt->fetch()) {
        $email = $reset['email'];
        
        // Update password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $updateQuery = "UPDATE users SET password_hash = ? WHERE email = ?";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->execute([$password_hash, $email]);
        
        // Mark token as used
        $markUsedQuery = "UPDATE password_resets SET used = 1 WHERE token = ?";
        $markUsedStmt = $db->prepare($markUsedQuery);
        $markUsedStmt->execute([$token]);
        
        // Log password reset
        logActivity('password_reset_completed', "Password reset completed for email: {$email}");
        
        echo json_encode([
            'success' => true, 
            'message' => 'Password has been reset successfully. You can now login with your new password.'
        ]);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired reset token']);
    }
} catch (Exception $e) {
    error_log("Password reset API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}
?>

