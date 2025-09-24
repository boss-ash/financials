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
$email = sanitizeInput($input['email'] ?? '');
$captcha_input = strtoupper(trim($input['captcha_input'] ?? ''));
$captcha_answer = strtoupper(trim($input['captcha_answer'] ?? ''));

if (empty($email)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Email is required']);
    exit();
} elseif (empty($captcha_input)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please enter the security code']);
    exit();
} elseif ($captcha_input !== $captcha_answer) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Security code is incorrect. Please try again.']);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Check if email exists
    $query = "SELECT id, username, email, first_name, last_name FROM users WHERE email = ? AND is_active = 1";
    $stmt = $db->prepare($query);
    $stmt->execute([$email]);
    
    if ($user = $stmt->fetch()) {
        // Generate reset token
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Store reset token in database
        $insertQuery = "INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)";
        $insertStmt = $db->prepare($insertQuery);
        $insertStmt->execute([$email, $token, $expires_at]);
        
        // Log password reset request
        logActivity('password_reset_requested', "Password reset requested for email: {$email}");
        
        // In a real application, you would send an email here
        // For demo purposes, we'll just return the reset link
        $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "/../reset-password.php?token=" . $token;
        
        echo json_encode([
            'success' => true, 
            'message' => 'Password reset instructions have been sent to your email address.',
            'reset_link' => $reset_link // Only for demo purposes
        ]);
    } else {
        // For security, don't reveal if email exists or not
        echo json_encode([
            'success' => true, 
            'message' => 'If an account with that email exists, password reset instructions have been sent.'
        ]);
    }
} catch (Exception $e) {
    error_log("Password reset API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}
?>

