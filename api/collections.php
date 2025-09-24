<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/currency.php';

// Check authentication
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit();
}

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

try {
    $database = new Database();
    $db = $database->getConnection();

    // Ensure archive table exists (idempotent)
    $ensureArchiveTable = function(PDO $db) {
        $db->exec(
            "CREATE TABLE IF NOT EXISTS collections_archive (
                id INT(11) NOT NULL AUTO_INCREMENT,
                original_id INT(11) NOT NULL,
                transaction_id VARCHAR(50) NOT NULL,
                customer_name VARCHAR(100) NOT NULL,
                amount DECIMAL(15,2) NOT NULL,
                payment_method ENUM('cash','check','bank_transfer','credit_card') NOT NULL,
                reference_number VARCHAR(100) DEFAULT NULL,
                description TEXT DEFAULT NULL,
                status ENUM('pending','completed','verified') DEFAULT 'pending',
                collected_by INT(11) DEFAULT NULL,
                created_at TIMESTAMP NULL DEFAULT NULL,
                updated_at TIMESTAMP NULL DEFAULT NULL,
                deleted_by INT(11) DEFAULT NULL,
                deleted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY original_id (original_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
    };
    
    switch ($method) {
        case 'GET':
            // Archived list when requested
            if (!empty($_GET['archived'])) {
                $ensureArchiveTable($db);
                $query = "SELECT id, original_id, transaction_id, customer_name, amount, payment_method, reference_number, description, status, created_at, deleted_at
                          FROM collections_archive";
                $conditions = [];
                $params = [];
                if (isset($_GET['search']) && $_GET['search'] !== '') {
                    $search = '%' . $_GET['search'] . '%';
                    $conditions[] = '(customer_name LIKE ? OR transaction_id LIKE ?)';
                    $params[] = $search; $params[] = $search;
                }
                if ($conditions) { $query .= ' WHERE ' . implode(' AND ', $conditions); }
                $query .= ' ORDER BY deleted_at DESC LIMIT 200';
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $rows = $stmt->fetchAll();
                echo json_encode(['success' => true, 'data' => $rows]);
                break;
            }

            // Get collections with user information
            $query = "SELECT c.*, u.first_name, u.last_name 
                      FROM collections c 
                      LEFT JOIN users u ON c.collected_by = u.id";
            $conditions = [];
            $params = [];

            // Dynamic filters
            if (isset($_GET['status']) && $_GET['status'] !== '') {
                $conditions[] = "c.status = ?";
                $params[] = $_GET['status'];
            }
            if (isset($_GET['search']) && $_GET['search'] !== '') {
                $conditions[] = "c.customer_name LIKE ?";
                $params[] = '%' . $_GET['search'] . '%';
            }
            // Pwede pang magdagdag dito ng ibang filters, e.g. date range, amount, etc.

            if (count($conditions) > 0) {
                $query .= " WHERE " . implode(' AND ', $conditions);
            }
            $query .= " ORDER BY c.created_at DESC";

            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $collections = $stmt->fetchAll();

            // Get statistics
            $statsQuery = "SELECT 
                COUNT(*) as total_count,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
                SUM(CASE WHEN status = 'verified' THEN 1 ELSE 0 END) as verified_count,
                SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_amount
                FROM collections";
            $statsStmt = $db->prepare($statsQuery);
            $statsStmt->execute();
            $stats = $statsStmt->fetch();

            echo json_encode(['success' => true, 'data' => $collections, 'stats' => $stats]);
            break;
            
        case 'POST':
            // Archive actions
            if (!empty($input['action'])) {
                $ensureArchiveTable($db);
                if ($input['action'] === 'restore_archived') {
                    $archiveId = filter_var($input['archive_id'] ?? null, FILTER_VALIDATE_INT);
                    if ($archiveId === false || $archiveId <= 0) { throw new Exception('Invalid archived ID'); }
                    $rowStmt = $db->prepare('SELECT * FROM collections_archive WHERE id = ?');
                    $rowStmt->execute([$archiveId]);
                    $row = $rowStmt->fetch(PDO::FETCH_ASSOC);
                    if (!$row) { throw new Exception('Archived record not found'); }
                    // Restore minimal required fields; timestamps will use defaults
                    $ins = $db->prepare("INSERT INTO collections (transaction_id, customer_name, amount, payment_method, status, reference_number, description, collected_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $ins->execute([
                        $row['transaction_id'], $row['customer_name'], $row['amount'], $row['payment_method'], $row['status'], $row['reference_number'], $row['description'], $row['collected_by']
                    ]);
                    $delA = $db->prepare('DELETE FROM collections_archive WHERE id = ?');
                    $delA->execute([$archiveId]);
                    echo json_encode(['success' => true, 'message' => 'Collection restored successfully']);
                    break;
                }
                if ($input['action'] === 'delete_archived') {
                    $archiveId = filter_var($input['archive_id'] ?? null, FILTER_VALIDATE_INT);
                    if ($archiveId === false || $archiveId <= 0) { throw new Exception('Invalid archived ID'); }
                    $delA = $db->prepare('DELETE FROM collections_archive WHERE id = ?');
                    $delA->execute([$archiveId]);
                    if ($delA->rowCount() === 0) { throw new Exception('Archived record not found'); }
                    echo json_encode(['success' => true, 'message' => 'Archived collection deleted']);
                    break;
                }
            }

            // Create new collection
            if (!verifyCSRFToken($input['csrf_token'] ?? '')) {
                throw new Exception('Invalid CSRF token');
            }
            
            $transaction_id = 'COLL' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            $query = "INSERT INTO collections (transaction_id, customer_name, amount, payment_method, status, reference_number, description, collected_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($query);
            $stmt->execute([
                $transaction_id,
                $input['customer_name'],
                formatCurrencyForDB($input['amount']),
                $input['payment_method'],
                $input['status'] ?? 'pending',
                $input['reference_number'] ?? '',
                $input['description'] ?? '',
                $_SESSION['user_id']
            ]);
            
            logActivity('collection_created', "Created collection {$transaction_id} for {$input['customer_name']}");
            
            echo json_encode(['success' => true, 'message' => 'Collection created successfully']);
            break;
            
        case 'PUT':
            // Update collection
            if (!verifyCSRFToken($input['csrf_token'] ?? '')) {
                throw new Exception('Invalid CSRF token');
            }
            
            $query = "UPDATE collections SET customer_name = ?, amount = ?, payment_method = ?, status = ?, reference_number = ?, description = ? WHERE id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([
                $input['customer_name'],
                formatCurrencyForDB($input['amount']),
                $input['payment_method'],
                $input['status'],
                $input['reference_number'] ?? '',
                $input['description'] ?? '',
                $input['id']
            ]);
            
            logActivity('collection_updated', "Updated collection ID {$input['id']}");
            
            echo json_encode(['success' => true, 'message' => 'Collection updated successfully']);
            break;
            
        case 'DELETE':
            // Delete collection (archive first)
            if (!verifyCSRFToken($input['csrf_token'] ?? '')) {
                throw new Exception('Invalid CSRF token');
            }

            $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || $id <= 0) { throw new Exception('Invalid collection ID'); }

            // Ensure archive table exists first
            $ensureArchiveTable($db);

            // Archive via INSERT ... SELECT then delete
            $archiveSql = "INSERT INTO collections_archive (
                    original_id, transaction_id, customer_name, amount, payment_method, reference_number, description, status, collected_by, created_at, updated_at, deleted_by
                )
                SELECT id, transaction_id, customer_name, amount, payment_method, reference_number, description, status, collected_by, created_at, NULL, :deleted_by
                FROM collections WHERE id = :id LIMIT 1";
            $archiveStmt = $db->prepare($archiveSql);
            $archiveStmt->execute([
                ':deleted_by' => $_SESSION['user_id'] ?? null,
                ':id' => $id
            ]);
            if ($archiveStmt->rowCount() === 0) {
                throw new Exception('Collection not found');
            }

            $delStmt = $db->prepare('DELETE FROM collections WHERE id = ? LIMIT 1');
            $delStmt->execute([$id]);

            logActivity('collection_archived', "Archived and deleted collection ID {$id}");
            echo json_encode(['success' => true, 'message' => 'Collection archived and deleted successfully']);
            break;
            
        default:
            throw new Exception('Method not allowed');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>


