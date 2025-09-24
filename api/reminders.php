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

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $action = strtolower(trim($_GET['action'] ?? $_POST['action'] ?? 'list_overdue'));

    if ($method === 'GET') {
        switch ($action) {
            case 'list_overdue': {
                // Overdue payables and receivables
                $payablesStmt = $db->prepare("SELECT id, vendor_name AS name, invoice_number, due_date, (amount - paid_amount) AS outstanding, 'payable' AS kind FROM accounts_payable WHERE due_date < CURDATE() AND status != 'paid' ORDER BY due_date ASC");
                $payablesStmt->execute();
                $receivablesStmt = $db->prepare("SELECT id, customer_name AS name, invoice_number, due_date, (amount - paid_amount) AS outstanding, 'receivable' AS kind FROM accounts_receivable WHERE due_date < CURDATE() AND status != 'paid' ORDER BY due_date ASC");
                $receivablesStmt->execute();
                echo json_encode(['success' => true, 'data' => [
                    'payables' => $payablesStmt->fetchAll(),
                    'receivables' => $receivablesStmt->fetchAll(),
                ]]);
                break;
            }
            default: {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
            }
        }
        exit();
    }

    // Mutations
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verifyCSRFToken($token)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit();
    }

    if ($method === 'POST') {
        switch ($action) {
            case 'send_reminder': {
                $kind = strtolower(trim($_POST['kind'] ?? ''));
                $id = (int)($_POST['id'] ?? 0);
                if (!in_array($kind, ['payable','receivable'], true) || $id <= 0) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
                    exit();
                }
                // Stub: In real system, dispatch email/SMS. Here we just log activity.
                logActivity('send_reminder', 'Sent reminder for ' . $kind . ' #' . $id);
                echo json_encode(['success' => true, 'message' => 'Reminder queued']);
                break;
            }
            default: {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
            }
        }
        exit();
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>



