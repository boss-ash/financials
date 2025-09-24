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
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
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

    // Ensure archive table exists (idempotent)
    $ensureArchiveTable = function(PDO $db) {
        $db->exec(
            "CREATE TABLE IF NOT EXISTS budgets_archive (
                id INT(11) NOT NULL AUTO_INCREMENT,
                original_id INT(11) NOT NULL,
                budget_name VARCHAR(100) NOT NULL,
                category VARCHAR(50) NOT NULL,
                allocated_amount DECIMAL(15,2) NOT NULL,
                spent_amount DECIMAL(15,2) DEFAULT 0.00,
                period_start DATE NOT NULL,
                period_end DATE NOT NULL,
                status ENUM('active','inactive','completed','utilized') DEFAULT 'active',
                created_by INT(11) NOT NULL,
                created_at TIMESTAMP NULL DEFAULT NULL,
                updated_at TIMESTAMP NULL DEFAULT NULL,
                deleted_by INT(11) DEFAULT NULL,
                deleted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY original_id (original_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
    };

    $input = json_decode(file_get_contents('php://input'), true);
    $method = $_SERVER['REQUEST_METHOD'];

    switch ($method) {
        case 'GET':
            // Return archived budgets if requested
            if (!empty($_GET['archived'])) {
                $ensureArchiveTable($db);
                $query = "SELECT id, original_id, budget_name, category, allocated_amount, spent_amount, period_start, period_end, status, created_by, created_at, deleted_at
                          FROM budgets_archive";
                $conditions = [];
                $params = [];
                if (isset($_GET['search']) && $_GET['search'] !== '') {
                    $search = '%' . $_GET['search'] . '%';
                    $conditions[] = '(budget_name LIKE ? OR category LIKE ?)';
                    $params[] = $search; $params[] = $search;
                }
                if ($conditions) { $query .= ' WHERE ' . implode(' AND ', $conditions); }
                $query .= ' ORDER BY deleted_at DESC LIMIT 200';
                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode(['success' => true, 'data' => $rows]);
                break;
            }

            $query = "SELECT 
                b.*, 
                COALESCE(u.first_name, 'System') AS first_name,
                COALESCE(u.last_name, 'User') AS last_name
            FROM budgets b
            LEFT JOIN users u ON b.created_by = u.id
            ORDER BY b.created_at DESC
            LIMIT 200";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $budgets = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'data' => $budgets]);
            break;

        case 'POST':
            if (!$input) {
                throw new Exception('Invalid input data');
            }

            // Archive actions
            if (!empty($input['action'])) {
                $ensureArchiveTable($db);
                if ($input['action'] === 'restore_archived') {
                    $archiveId = filter_var($input['archive_id'] ?? null, FILTER_VALIDATE_INT);
                    if ($archiveId === false || $archiveId <= 0) { throw new Exception('Invalid archived ID'); }
                    $rowStmt = $db->prepare('SELECT * FROM budgets_archive WHERE id = ?');
                    $rowStmt->execute([$archiveId]);
                    $row = $rowStmt->fetch(PDO::FETCH_ASSOC);
                    if (!$row) { throw new Exception('Archived record not found'); }
                    $ins = $db->prepare("INSERT INTO budgets (budget_name, category, allocated_amount, spent_amount, period_start, period_end, status, created_by, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)");
                    $ins->execute([
                        $row['budget_name'], $row['category'], $row['allocated_amount'], $row['spent_amount'], $row['period_start'], $row['period_end'], $row['status'], $row['created_by'], $row['created_at'], $row['updated_at']
                    ]);
                    $delA = $db->prepare('DELETE FROM budgets_archive WHERE id = ?');
                    $delA->execute([$archiveId]);
                    echo json_encode(['success' => true, 'message' => 'Budget restored successfully']);
                    break;
                }
                if ($input['action'] === 'delete_archived') {
                    $archiveId = filter_var($input['archive_id'] ?? null, FILTER_VALIDATE_INT);
                    if ($archiveId === false || $archiveId <= 0) { throw new Exception('Invalid archived ID'); }
                    $delA = $db->prepare('DELETE FROM budgets_archive WHERE id = ?');
                    $delA->execute([$archiveId]);
                    if ($delA->rowCount() === 0) { throw new Exception('Archived record not found'); }
                    echo json_encode(['success' => true, 'message' => 'Archived budget deleted']);
                    break;
                }
            }

            // Verify CSRF token
            if (!verifyCSRFToken($input['csrf_token'] ?? '')) {
                throw new Exception('Invalid CSRF token');
            }

            $budgetName = trim((string)($input['budget_name'] ?? ''));
            $category = trim((string)($input['category'] ?? ''));
            $allocatedAmount = formatCurrencyForDB($input['allocated_amount'] ?? null);
            $periodStart = (string)($input['period_start'] ?? '');
            $periodEnd = (string)($input['period_end'] ?? '');

            if ($budgetName === '' || $category === '' || $allocatedAmount === false || $allocatedAmount <= 0 || $periodStart === '' || $periodEnd === '') {
                throw new Exception('Missing or invalid fields');
            }

            $validCategories = ['Operations', 'Marketing', 'Capital', 'Maintenance'];
            if (!in_array($category, $validCategories)) {
                throw new Exception('Invalid category');
            }

            $query = "INSERT INTO budgets (
                budget_name, category, allocated_amount, spent_amount, period_start, period_end, status, created_by
            ) VALUES (?, ?, ?, 0, ?, ?, 'active', ?)";
            $stmt = $db->prepare($query);
            $stmt->execute([
                $budgetName,
                $category,
                $allocatedAmount,
                $periodStart,
                $periodEnd,
                $_SESSION['user_id']
            ]);

            logActivity('budget_created', "Created budget '{$budgetName}' for {$category}");

            echo json_encode(['success' => true, 'message' => 'Budget created successfully']);
            break;

        case 'PUT':
            if (!$input || empty($input['id'])) {
                throw new Exception('Invalid input. Budget ID is required.');
            }

            // Verify CSRF token
            if (!verifyCSRFToken($input['csrf_token'] ?? '')) {
                throw new Exception('Invalid CSRF token');
            }

            $id = filter_var($input['id'], FILTER_VALIDATE_INT);
            if ($id === false || $id <= 0) {
                throw new Exception('Invalid budget ID');
            }

            // Check if budget exists
            $checkQuery = "SELECT id FROM budgets WHERE id = ?";
            $checkStmt = $db->prepare($checkQuery);
            $checkStmt->execute([$id]);
            if (!$checkStmt->fetch()) {
                throw new Exception('Budget not found');
            }

            $fields = [];
            $params = [];

            // Validate and prepare fields for update
            if (isset($input['budget_name'])) {
                $budgetName = trim((string)$input['budget_name']);
                if ($budgetName === '') {
                    throw new Exception('Budget name cannot be empty');
                }
                $fields[] = 'budget_name = ?';
                $params[] = $budgetName;
            }

            if (isset($input['category'])) {
                $validCategories = ['Operations', 'Marketing', 'Capital', 'Maintenance'];
                if (!in_array($input['category'], $validCategories)) {
                    // Try case-insensitive match
                    $found = false;
                    foreach ($validCategories as $cat) {
                        if (strcasecmp($input['category'], $cat) === 0) {
                            $found = true;
                            $input['category'] = $cat; // normalize
                            break;
                        }
                    }
                    if (!$found) {
                        throw new Exception('Invalid category');
                    }
                }
                $fields[] = 'category = ?';
                $params[] = $input['category'];
            }

            if (isset($input['allocated_amount'])) {
                $val = formatCurrencyForDB($input['allocated_amount']);
                if ($val <= 0) {
                    throw new Exception('Invalid allocated amount');
                }
                $fields[] = 'allocated_amount = ?';
                $params[] = $val;
            }

            if (isset($input['spent_amount'])) {
                $val = formatCurrencyForDB($input['spent_amount']);
                if ($val < 0) {
                    throw new Exception('Invalid spent amount');
                }
                $fields[] = 'spent_amount = ?';
                $params[] = $val;
            }

            if (isset($input['period_start'])) {
                $periodStart = trim((string)$input['period_start']);
                if ($periodStart === '') {
                    throw new Exception('Period start cannot be empty');
                }
                $fields[] = 'period_start = ?';
                $params[] = $periodStart;
            }

            if (isset($input['period_end'])) {
                $periodEnd = trim((string)$input['period_end']);
                if ($periodEnd === '') {
                    throw new Exception('Period end cannot be empty');
                }
                $fields[] = 'period_end = ?';
                $params[] = $periodEnd;
            }

            if (isset($input['status'])) {
                $validStatuses = ['active', 'inactive', 'utilized'];
                $status = strtolower(trim($input['status']));
                if (!in_array($status, $validStatuses)) {
                    throw new Exception('Invalid status: ' . $status . '. Valid statuses are: ' . implode(', ', $validStatuses));
                }
                $fields[] = 'status = ?';
                $params[] = $status;
            }

            if (empty($fields)) {
                throw new Exception('No fields to update');
            }

            // Update budget
            $params[] = $id;
            $query = 'UPDATE budgets SET ' . implode(', ', $fields) . ' WHERE id = ?';
            $stmt = $db->prepare($query);
            $stmt->execute($params);

            if ($stmt->rowCount() === 0) {
                // No changes, but treat as success
                echo json_encode(['success' => true, 'message' => 'No changes made, but update processed.']);
                exit;
            }

            logActivity('budget_updated', "Updated budget ID {$id}");

            echo json_encode(['success' => true, 'message' => 'Budget updated successfully']);
            break;

        case 'DELETE':
            if (!$input || empty($input['id'])) {
                throw new Exception('Invalid input. Budget ID is required.');
            }

            // Verify CSRF token
            if (!verifyCSRFToken($input['csrf_token'] ?? '')) {
                throw new Exception('Invalid CSRF token');
            }

            $id = filter_var($input['id'], FILTER_VALIDATE_INT);
            if ($id === false || $id <= 0) {
                throw new Exception('Invalid budget ID');
            }

            // Ensure archive table exists first
            $ensureArchiveTable($db);

            // Archive then delete
            $archiveSql = "INSERT INTO budgets_archive (
                    original_id, budget_name, category, allocated_amount, spent_amount, period_start, period_end, status, created_by, created_at, updated_at, deleted_by
                )
                SELECT id, budget_name, category, allocated_amount, spent_amount, period_start, period_end, status, created_by, created_at, updated_at, :deleted_by
                FROM budgets WHERE id = :id LIMIT 1";
            $archiveStmt = $db->prepare($archiveSql);
            $archiveStmt->execute([
                ':deleted_by' => $_SESSION['user_id'] ?? null,
                ':id' => $id
            ]);
            if ($archiveStmt->rowCount() === 0) {
                throw new Exception('Budget not found');
            }

            $stmt = $db->prepare('DELETE FROM budgets WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);

            logActivity('budget_archived', "Archived and deleted budget ID {$id}");

            echo json_encode(['success' => true, 'message' => 'Budget archived and deleted successfully']);
            break;

        default:
            throw new Exception('Invalid request method');
    }
} catch (Exception $e) {
    error_log('Budgets API Error: ' . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
exit;
?>
