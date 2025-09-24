<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Check if user_id is in session
if (!isset($_SESSION['temp_user_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No active 2FA session']);
    exit();
}

$user_id = $_SESSION['temp_user_id'];

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get user info
    $query = "SELECT username, email, first_name, last_name FROM users WHERE id = ? AND is_active = 1";
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id]);
    
    if (!$user = $stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit();
    }
    
    // Generate new 4-digit PIN
    $pin_code = str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
    $expires_at = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    
    // Invalidate old PINs
    $invalidateQuery = "UPDATE two_factor_auth SET used = 1 WHERE user_id = ? AND used = 0";
    $invalidateStmt = $db->prepare($invalidateQuery);
    $invalidateStmt->execute([$user_id]);
    
    // Store new PIN
    $insertQuery = "INSERT INTO two_factor_auth (user_id, pin_code, expires_at) VALUES (?, ?, ?)";
    $insertStmt = $db->prepare($insertQuery);
    $insertStmt->execute([$user_id, $pin_code, $expires_at]);
    
    // Log refresh activity
    logActivity('2fa_pin_refresh', "New 4-digit PIN generated for user: {$user['username']} - PIN: {$pin_code}");
    
    echo json_encode([
        'success' => true, 
        'message' => 'New PIN generated successfully',
        'pin_code' => $pin_code
    ]);
    
} catch (Exception $e) {
    error_log("PIN refresh error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}
?>



