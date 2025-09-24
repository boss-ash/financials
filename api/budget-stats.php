<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/currency.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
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

    $database = new Database();
    $db = $database->getConnection();

    // Get budget statistics
    $statsQuery = "SELECT 
        COUNT(*) as total_count,
        COALESCE(SUM(allocated_amount), 0) as total_allocated,
        COALESCE(SUM(spent_amount), 0) as total_spent,
        COALESCE(SUM(allocated_amount - spent_amount), 0) as total_remaining,
        COALESCE(AVG(CASE WHEN allocated_amount > 0 THEN (spent_amount / allocated_amount) * 100 ELSE 0 END), 0) as avg_utilization
        FROM budgets WHERE status = 'active'";
    
    $statsStmt = $db->prepare($statsQuery);
    $statsStmt->execute();
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

    // Get category breakdown
    $categoryQuery = "SELECT 
        category,
        COUNT(*) as count,
        COALESCE(SUM(allocated_amount), 0) as allocated,
        COALESCE(SUM(spent_amount), 0) as spent
        FROM budgets 
        WHERE status = 'active' 
        GROUP BY category";
    
    $categoryStmt = $db->prepare($categoryQuery);
    $categoryStmt->execute();
    $categoryStats = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true, 
        'data' => [
            'stats' => $stats,
            'category_breakdown' => $categoryStats
        ]
    ]);

} catch (Exception $e) {
    error_log('Budget Stats API Error: ' . $e->getMessage());
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
exit;
?>

