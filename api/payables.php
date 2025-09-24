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
    $action = strtolower(trim($_GET['action'] ?? $_POST['action'] ?? 'list'));

    // Ensure archive table exists (idempotent)
    $ensureArchiveTable = function(PDO $db) {
        $db->exec(
            "CREATE TABLE IF NOT EXISTS accounts_payable_archive (
                id INT(11) NOT NULL AUTO_INCREMENT,
                original_id INT(11) NOT NULL,
                vendor_name VARCHAR(100) NOT NULL,
                invoice_number VARCHAR(100) NOT NULL,
                invoice_date DATE NOT NULL,
                due_date DATE NOT NULL,
                amount DECIMAL(15,2) NOT NULL,
                paid_amount DECIMAL(15,2) DEFAULT 0.00,
                status ENUM('open','partial','paid','overdue') DEFAULT 'open',
                description TEXT DEFAULT NULL,
                created_at TIMESTAMP NULL DEFAULT NULL,
                updated_at TIMESTAMP NULL DEFAULT NULL,
                deleted_by INT(11) DEFAULT NULL,
                deleted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY original_id (original_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
    };

    if ($method === 'GET') {
        switch ($action) {
            case 'list': {
                $stmt = $db->prepare("SELECT * FROM accounts_payable ORDER BY due_date ASC");
                $stmt->execute();
                echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
                break;
            }
            case 'archived': {
                $ensureArchiveTable($db);
                $q = "SELECT * FROM accounts_payable_archive";
                $params = [];
                $search = trim($_GET['search'] ?? '');
                if ($search !== '') {
                    $q .= " WHERE vendor_name LIKE ? OR invoice_number LIKE ?";
                    $like = '%' . $search . '%';
                    $params = [$like, $like];
                }
                $q .= " ORDER BY deleted_at DESC LIMIT 300";
                $st = $db->prepare($q);
                $st->execute($params);
                echo json_encode(['success' => true, 'data' => $st->fetchAll()]);
                break;
            }
            case 'stats': {
                $query = "SELECT 
                    COUNT(*) as total_count,
                    SUM(amount) as total_amount,
                    SUM(amount - paid_amount) as outstanding_amount,
                    SUM(CASE WHEN due_date < CURDATE() AND status != 'paid' THEN amount - paid_amount ELSE 0 END) as overdue_amount
                FROM accounts_payable";
                $stmt = $db->prepare($query);
                $stmt->execute();
                echo json_encode(['success' => true, 'data' => $stmt->fetch()]);
                break;
            }
            case 'aging': {
                // Calculate aging buckets based on outstanding balances
                $query = "SELECT due_date, (amount - paid_amount) AS outstanding, status FROM accounts_payable";
                $stmt = $db->prepare($query);
                $stmt->execute();
                $rows = $stmt->fetchAll();

                $buckets = [
                    'current' => 0.0,
                    'days_30' => 0.0,
                    'days_60' => 0.0,
                    'days_90_plus' => 0.0,
                ];

                $today = new DateTime('today');
                foreach ($rows as $row) {
                    $outstanding = (float)($row['outstanding'] ?? 0);
                    if ($outstanding <= 0) { continue; }
                    $due = new DateTime($row['due_date']);
                    $diffDays = (int)$due->diff($today)->format('%r%a'); // negative if future
                    // Current (not overdue)
                    if ($diffDays < 0) {
                        $buckets['current'] += $outstanding;
                    } else {
                        if ($diffDays < 30) {
                            $buckets['days_30'] += $outstanding;
                        } elseif ($diffDays < 60) {
                            $buckets['days_60'] += $outstanding;
                        } else {
                            $buckets['days_90_plus'] += $outstanding;
                        }
                    }
                }

                echo json_encode(['success' => true, 'data' => $buckets]);
                break;
            }
            default: {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
            }
        }
        exit();
    }

    // For mutating actions, validate CSRF
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verifyCSRFToken($token)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit();
    }

    if ($method === 'POST') {
        switch ($action) {
            case 'restore_archived': {
                $ensureArchiveTable($db);
                $id = (int)($_POST['archive_id'] ?? 0);
                if ($id <= 0) { http_response_code(422); echo json_encode(['success'=>false,'message'=>'Invalid archived ID']); exit(); }
                $row = $db->prepare("SELECT * FROM accounts_payable_archive WHERE id = ?");
                $row->execute([$id]);
                $r = $row->fetch(PDO::FETCH_ASSOC);
                if (!$r) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'Archived record not found']); exit(); }
                $ins = $db->prepare("INSERT INTO accounts_payable (vendor_name, invoice_number, invoice_date, due_date, amount, paid_amount, status, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([$r['vendor_name'], $r['invoice_number'], $r['invoice_date'], $r['due_date'], $r['amount'], $r['paid_amount'], $r['status'], $r['description']]);
                $db->prepare("DELETE FROM accounts_payable_archive WHERE id = ?")->execute([$id]);
                echo json_encode(['success'=>true,'message'=>'Payable restored successfully']);
                break;
            }
            case 'delete_archived': {
                $ensureArchiveTable($db);
                $id = (int)($_POST['archive_id'] ?? 0);
                if ($id <= 0) { http_response_code(422); echo json_encode(['success'=>false,'message'=>'Invalid archived ID']); exit(); }
                $del = $db->prepare("DELETE FROM accounts_payable_archive WHERE id = ?");
                $del->execute([$id]);
                if ($del->rowCount() === 0) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'Archived record not found']); exit(); }
                echo json_encode(['success'=>true,'message'=>'Archived payable deleted']);
                break;
            }
            case 'mark_paid': {
                $id = (int)($_POST['id'] ?? 0);
                $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : null; // optional for partial
                if ($id <= 0) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
                    exit();
                }

                // Fetch current row
                $stmt = $db->prepare("SELECT amount, paid_amount FROM accounts_payable WHERE id = ?");
                $stmt->execute([$id]);
                $row = $stmt->fetch();
                if (!$row) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'message' => 'Record not found']);
                    exit();
                }

                $newPaid = $row['amount'];
                $newStatus = 'paid';
                if ($amount !== null) {
                    $proposed = max(0.0, (float)$row['paid_amount']) + max(0.0, $amount);
                    $newPaid = min((float)$row['amount'], $proposed);
                    $outstanding = (float)$row['amount'] - $newPaid;
                    if ($outstanding <= 0.00001) {
                        $newStatus = 'paid';
                    } elseif ($newPaid > 0) {
                        $newStatus = 'partial';
                    } else {
                        $newStatus = 'open';
                    }
                }

                $upd = $db->prepare("UPDATE accounts_payable SET paid_amount = ?, status = ? WHERE id = ?");
                $upd->execute([$newPaid, $newStatus, $id]);

                logActivity('payable_mark_paid', 'Marked payable #' . $id . ' as ' . $newStatus);
                echo json_encode(['success' => true, 'message' => 'Updated', 'status' => $newStatus, 'paid_amount' => $newPaid]);
                break;
            }
            case 'edit': {
                $id = (int)($_POST['id'] ?? 0);
                $vendor_name = trim($_POST['vendor_name'] ?? '');
                $invoice_number = trim($_POST['invoice_number'] ?? '');
                $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0;
                $paid_amount = isset($_POST['paid_amount']) ? (float)$_POST['paid_amount'] : 0;
                $due_date = trim($_POST['due_date'] ?? '');
                $status = trim($_POST['status'] ?? 'open');
                if ($id <= 0 || $vendor_name === '' || $invoice_number === '' || $amount < 0 || $paid_amount < 0 || $due_date === '' || !in_array($status, ['open','partial','paid'])) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'message' => 'Invalid input']);
                    exit();
                }
                $upd = $db->prepare("UPDATE accounts_payable SET vendor_name=?, invoice_number=?, amount=?, paid_amount=?, due_date=?, status=? WHERE id=?");
                $upd->execute([$vendor_name, $invoice_number, $amount, $paid_amount, $due_date, $status, $id]);
                logActivity('payable_edit', 'Edited payable #' . $id);
                echo json_encode(['success' => true, 'message' => 'Payable updated']);
                break;
            }
            case 'delete': {
                $id = (int)($_POST['id'] ?? 0);
                if ($id <= 0) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
                    exit();
                }
                // Archive first then delete
                $ensureArchiveTable($db);
                $archive = $db->prepare("INSERT INTO accounts_payable_archive (original_id, vendor_name, invoice_number, invoice_date, due_date, amount, paid_amount, status, description, created_at, updated_at, deleted_by)
                    SELECT id, vendor_name, invoice_number, invoice_date, due_date, amount, paid_amount, status, description, created_at, NULL, :deleted_by
                    FROM accounts_payable WHERE id = :id LIMIT 1");
                $archive->execute([':deleted_by' => $_SESSION['user_id'] ?? null, ':id' => $id]);
                if ($archive->rowCount() === 0) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'Record not found']); exit(); }
                $del = $db->prepare("DELETE FROM accounts_payable WHERE id = ?");
                $del->execute([$id]);
                logActivity('payable_delete', 'Archived and deleted payable #' . $id);
                echo json_encode(['success' => true, 'message' => 'Payable archived and deleted']);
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


