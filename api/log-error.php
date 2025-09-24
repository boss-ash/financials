<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../config/database.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Check authentication
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        exit();
    }

    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid input data');
    }

    $database = new Database();
    $db = $database->getConnection();

    // Check if error_logs table exists
    $tableCheck = $db->query("SHOW TABLES LIKE 'error_logs'");
    if ($tableCheck->rowCount() > 0) {
        // Insert error log
        $query = "INSERT INTO error_logs (user_id, error_type, message, stack_trace, timestamp, user_agent, url) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            $_SESSION['user_id'] ?? 1,
            $input['type'] ?? 'unknown',
            $input['message'] ?? 'Unknown error',
            $input['stack'] ?? '',
            $input['timestamp'] ?? date('Y-m-d H:i:s'),
            $input['userAgent'] ?? '',
            $input['url'] ?? ''
        ]);
        echo json_encode(['success' => true, 'message' => 'Error logged successfully']);
    } else {
        // Table doesn't exist, just log to error log
        error_log('Error Log: ' . json_encode($input));
        echo json_encode(['success' => true, 'message' => 'Error logged to system log']);
    }

} catch (Exception $e) {
    error_log('Error Log API Error: ' . $e->getMessage());
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
exit;
?>

