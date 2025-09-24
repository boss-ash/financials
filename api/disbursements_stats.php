<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/currency.php';

// Set headers for CORS and JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Optionally enforce auth if needed
    // requireAuth();

    $database = new Database();
    $db = $database->getConnection();

    // Build robust aggregate queries
    $totalCount = (int)$db->query("SELECT COUNT(1) AS c FROM `disbursements`")->fetch(PDO::FETCH_ASSOC)['c'];
    $pendingCount = (int)$db->query("SELECT COUNT(1) AS c FROM `disbursements` WHERE LOWER(TRIM(`status`)) = 'pending'")->fetch(PDO::FETCH_ASSOC)['c'];
    $approvedCount = (int)$db->query("SELECT COUNT(1) AS c FROM `disbursements` WHERE LOWER(TRIM(`status`)) = 'approved'")->fetch(PDO::FETCH_ASSOC)['c'];
    $completedCount = (int)$db->query("SELECT COUNT(1) AS c FROM `disbursements` WHERE LOWER(TRIM(`status`)) = 'completed'")->fetch(PDO::FETCH_ASSOC)['c'];
    $totalAmountRow = $db->query("SELECT COALESCE(SUM(CAST(REPLACE(REPLACE(`amount`, ',', ''), '$', '') AS DECIMAL(15,2))), 0) AS s FROM `disbursements`")->fetch(PDO::FETCH_ASSOC);
    $totalAmount = isset($totalAmountRow['s']) ? (float)$totalAmountRow['s'] : 0.0;

    echo json_encode([
        'success' => true,
        'data' => [
            'total_count' => $totalCount,
            'pending_count' => $pendingCount,
            'approved_count' => $approvedCount,
            'completed_count' => $completedCount,
            'total_amount' => $totalAmount,
        ],
    ]);
} catch (Exception $e) {
    error_log('Disbursements Stats API Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load disbursement stats',
    ]);
}
exit;
?>





