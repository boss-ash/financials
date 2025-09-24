<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        exit();
    }

    $database = new Database();
    $db = $database->getConnection();

    $typeFilter = isset($_GET['type']) ? strtolower(trim($_GET['type'])) : '';

    $query = "SELECT id, account_code, account_name, account_type FROM chart_of_accounts WHERE is_active = 1";
    $params = [];
    if ($typeFilter !== '' && in_array($typeFilter, ['asset','liability','equity','revenue','expense'])) {
        $query .= " AND account_type = ?";
        $params[] = $typeFilter;
    }
    $query .= " ORDER BY account_code";

    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $accounts = $stmt->fetchAll();

    echo json_encode(['success' => true, 'data' => $accounts]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>


