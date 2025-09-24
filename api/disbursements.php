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
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Create database connection
    $database = new Database();
    $db = $database->getConnection();

    // Ensure archive table exists (idempotent)
    $ensureArchiveTable = function(PDO $db) {
        $db->exec(
            "CREATE TABLE IF NOT EXISTS disbursements_archive (
                id INT(11) NOT NULL AUTO_INCREMENT,
                original_id INT(11) NOT NULL,
                transaction_id VARCHAR(50) NOT NULL,
                payee VARCHAR(100) NOT NULL,
                amount DECIMAL(15,2) NOT NULL,
                category VARCHAR(50) NOT NULL,
                description TEXT DEFAULT NULL,
                status ENUM('pending','approved','rejected','completed') DEFAULT 'pending',
                payment_method ENUM('cash','check','bank_transfer','credit_card') NOT NULL,
                check_number VARCHAR(50) DEFAULT NULL,
                bank_reference VARCHAR(100) DEFAULT NULL,
                approved_by INT(11) DEFAULT NULL,
                approved_at TIMESTAMP NULL DEFAULT NULL,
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

    // Get input data
    $input = json_decode(file_get_contents('php://input'), true);
    $method = $_SERVER['REQUEST_METHOD'];

    switch ($method) {
        case 'GET':
            // If archived flag is set, return archived disbursements
            if (!empty($_GET['archived'])) {
                // Ensure archive table exists before querying
                $ensureArchiveTable($db);

                $query = "SELECT 
                    da.id,
                    da.original_id,
                    da.transaction_id,
                    da.payee,
                    da.amount,
                    da.category,
                    da.status,
                    da.payment_method,
                    da.description,
                    da.created_at,
                    da.deleted_at,
                    da.deleted_by
                FROM disbursements_archive da";

                $conditions = [];
                $params = [];

                // Filter by payee or transaction
                if (isset($_GET['search']) && $_GET['search'] !== '') {
                    $search_term = '%' . $_GET['search'] . '%';
                    $conditions[] = "(da.payee LIKE ? OR da.transaction_id LIKE ?)";
                    $params[] = $search_term;
                    $params[] = $search_term;
                }

                if (!empty($conditions)) {
                    $query .= " WHERE " . implode(' AND ', $conditions);
                }

                $query .= " ORDER BY da.deleted_at DESC LIMIT 100";

                $stmt = $db->prepare($query);
                $stmt->execute($params);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $formatted = array_map(function($r) {
                    return [
                        'id' => (int)$r['id'],
                        'original_id' => (int)$r['original_id'],
                        'transaction_id' => $r['transaction_id'],
                        'payee' => $r['payee'],
                        'amount' => (float)$r['amount'],
                        'category' => $r['category'],
                        'status' => $r['status'],
                        'payment_method' => ucfirst(str_replace('_', ' ', $r['payment_method'])),
                        'description' => $r['description'] ?? '',
                        'created_at' => $r['created_at'],
                        'deleted_at' => $r['deleted_at'],
                        'deleted_by' => $r['deleted_by']
                    ];
                }, $rows);

                echo json_encode(['success' => true, 'data' => $formatted]);
                break;
            }

            // Retrieve active disbursements
            $query = "SELECT 
                d.id, 
                d.transaction_id, 
                d.payee, 
                d.amount, 
                d.category, 
                d.status, 
                d.payment_method, 
                d.description,
                d.created_at,
                COALESCE(u.first_name, 'System') AS first_name,
                COALESCE(u.last_name, 'User') AS last_name
            FROM disbursements d 
            LEFT JOIN users u ON d.created_by = u.id";
            
            $conditions = [];
            $params = [];

            // Filter by status
            if (isset($_GET['status']) && !empty($_GET['status'])) {
                // Support multiple status filtering
                $statuses = is_array($_GET['status']) ? $_GET['status'] : explode(',', $_GET['status']);
                
                // Validate statuses
                $validStatuses = ['pending', 'approved', 'completed', 'rejected'];
                $filteredStatuses = array_intersect($statuses, $validStatuses);
                
                if (!empty($filteredStatuses)) {
                    $placeholders = implode(',', array_fill(0, count($filteredStatuses), '?'));
                    $conditions[] = "d.status IN ($placeholders)";
                    $params = array_merge($params, $filteredStatuses);
                }
            }

            // Filter by payee (or transaction_id)
            if (isset($_GET['search']) && !empty($_GET['search'])) {
                $search_term = '%' . $_GET['search'] . '%';
                $conditions[] = "(d.payee LIKE ? OR d.transaction_id LIKE ?)";
                $params[] = $search_term;
                $params[] = $search_term;
            }

            if (!empty($conditions)) {
                $query .= " WHERE " . implode(' AND ', $conditions);
            }

            error_log("Disbursement GET Query: " . $query);
            error_log("Disbursement GET Params: " . print_r($params, true));

            $query .= " ORDER BY d.created_at DESC 
            LIMIT 100";
            
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $disbursements = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Format disbursements
            $formattedDisbursements = array_map(function($disbursement) {
                return [
                    'id' => $disbursement['id'],
                    'transaction_id' => $disbursement['transaction_id'],
                    'payee' => $disbursement['payee'],
                    'amount' => (float)$disbursement['amount'],
                    'category' => $disbursement['category'],
                    'status' => $disbursement['status'],
                    'payment_method' => ucfirst(str_replace('_', ' ', $disbursement['payment_method'])),
                    'created_by' => trim($disbursement['first_name'] . ' ' . $disbursement['last_name']),
                    'created_at' => date('M j, Y', strtotime($disbursement['created_at'])),
                    'description' => $disbursement['description'] ?? ''
                ];
            }, $disbursements);
            
            echo json_encode([
                'success' => true, 
                'data' => $formattedDisbursements
            ]);
            break;

        case 'POST':
            // Validate input
            if (!$input) {
                throw new Exception('Invalid input data');
            }

            // Handle archive actions within POST
            if (!empty($input['action'])) {
                // Ensure archive table exists for archive operations
                $ensureArchiveTable($db);

                if ($input['action'] === 'restore_archived') {
                    $archiveId = filter_var($input['archive_id'] ?? null, FILTER_VALIDATE_INT);
                    if ($archiveId === false || $archiveId <= 0) {
                        throw new Exception('Invalid archived ID');
                    }

                    // Fetch archived row
                    $rowStmt = $db->prepare('SELECT * FROM disbursements_archive WHERE id = ?');
                    $rowStmt->execute([$archiveId]);
                    $row = $rowStmt->fetch(PDO::FETCH_ASSOC);
                    if (!$row) {
                        throw new Exception('Archived record not found');
                    }

                    // Insert back to disbursements
                    $ins = $db->prepare("INSERT INTO disbursements (
                        transaction_id, payee, amount, category, description, status, payment_method, check_number, bank_reference, approved_by, approved_at, created_by, created_at, updated_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $ins->execute([
                        $row['transaction_id'],
                        $row['payee'],
                        $row['amount'],
                        $row['category'],
                        $row['description'],
                        $row['status'],
                        $row['payment_method'],
                        $row['check_number'],
                        $row['bank_reference'],
                        $row['approved_by'],
                        $row['approved_at'],
                        $row['created_by'],
                        $row['created_at'],
                        $row['updated_at']
                    ]);

                    // Remove from archive
                    $delA = $db->prepare('DELETE FROM disbursements_archive WHERE id = ?');
                    $delA->execute([$archiveId]);

                    echo json_encode(['success' => true, 'message' => 'Disbursement restored successfully']);
                    break;
                }

                if ($input['action'] === 'delete_archived') {
                    $archiveId = filter_var($input['archive_id'] ?? null, FILTER_VALIDATE_INT);
                    if ($archiveId === false || $archiveId <= 0) {
                        throw new Exception('Invalid archived ID');
                    }
                    $delA = $db->prepare('DELETE FROM disbursements_archive WHERE id = ?');
                    $delA->execute([$archiveId]);
                    if ($delA->rowCount() === 0) {
                        throw new Exception('Archived record not found');
                    }
                    echo json_encode(['success' => true, 'message' => 'Archived disbursement deleted']);
                    break;
                }
            }

            // Verify CSRF token if needed
            // if (!verifyCSRFToken($input['csrf_token'] ?? '')) {
            //     throw new Exception('Invalid CSRF token');
            // }

            // Validate required fields
            $requiredFields = ['payee', 'amount', 'category', 'payment_method'];
            foreach ($requiredFields as $field) {
                if (empty($input[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }

            // Validate amount
            $amount = formatCurrencyForDB($input['amount']);
            if ($amount <= 0) {
                throw new Exception('Invalid amount. Must be a positive number.');
            }

            // Validate payment method
            $validPaymentMethods = ['cash', 'check', 'bank_transfer', 'credit_card'];
            if (!in_array($input['payment_method'], $validPaymentMethods)) {
                throw new Exception('Invalid payment method.');
            }

            // Validate category
            $validCategories = ['Operations', 'Marketing', 'Capital', 'Maintenance'];
            if (!in_array($input['category'], $validCategories)) {
                throw new Exception('Invalid category.');
            }

            // Generate unique transaction ID
            $transaction_id = 'DISB' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

            // Prepare SQL query
            $query = "INSERT INTO disbursements (
                transaction_id, 
                payee, 
                amount, 
                category, 
                description, 
                payment_method, 
                created_by,
                status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

            // Execute query
            $stmt = $db->prepare($query);
            $stmt->execute([
                $transaction_id,
                $input['payee'],
                $amount,
                $input['category'],
                $input['description'] ?? '',
                $input['payment_method'],
                $_SESSION['user_id'] ?? 1, // Default to user 1 if no session
                'pending'
            ]);

            // --- BEGIN LEDGER ENTRY USING PROVIDED ACCOUNT IDS ---
            try {
                // Validate account IDs
                $expenseAccountId = isset($input['expense_account_id']) ? (int)$input['expense_account_id'] : 0;
                $assetAccountId = isset($input['asset_account_id']) ? (int)$input['asset_account_id'] : 0;

                if ($expenseAccountId <= 0 || $assetAccountId <= 0) {
                    throw new Exception('Missing required account selections');
                }

                // Ensure accounts exist and are active
                $acctCheck = $db->prepare("SELECT id, account_type FROM chart_of_accounts WHERE id IN (?, ?) AND is_active = 1");
                $acctCheck->execute([$expenseAccountId, $assetAccountId]);
                $found = $acctCheck->fetchAll(PDO::FETCH_ASSOC);
                if (count($found) < 2) {
                    throw new Exception('Invalid account selection');
                }

                // Create journal entry
                $entry_number = 'DISB-JE' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                $entry_date = date('Y-m-d');
                $desc = 'Disbursement to ' . $input['payee'] . ' (' . $input['category'] . ')';
                $journalStmt = $db->prepare("INSERT INTO journal_entries (entry_number, description, entry_date, total_debit, total_credit, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                $journalStmt->execute([
                    $entry_number,
                    $desc,
                    $entry_date,
                    $amount,
                    $amount,
                    $_SESSION['user_id'] ?? 1
                ]);
                $journal_entry_id = $db->lastInsertId();

                // Debit expense
                $debitStmt = $db->prepare("INSERT INTO journal_entry_lines (journal_entry_id, account_id, debit_amount, credit_amount, description) VALUES (?, ?, ?, 0, ?)");
                $debitStmt->execute([
                    $journal_entry_id,
                    $expenseAccountId,
                    $amount,
                    $desc
                ]);

                // Credit asset (cash/bank)
                $creditStmt = $db->prepare("INSERT INTO journal_entry_lines (journal_entry_id, account_id, debit_amount, credit_amount, description) VALUES (?, ?, 0, ?, ?)");
                $creditStmt->execute([
                    $journal_entry_id,
                    $assetAccountId,
                    $amount,
                    $desc
                ]);
            } catch (Exception $e) {
                error_log('Ledger posting skipped: ' . $e->getMessage());
            }
            // --- END LEDGER ENTRY USING PROVIDED ACCOUNT IDS ---

            // Return success response
            echo json_encode([
                'success' => true,
                'message' => 'Disbursement created successfully',
                'transaction_id' => $transaction_id
            ]);
            break;

        case 'PUT':
            // Update existing disbursement
            if (!$input || empty($input['id'])) {
                throw new Exception('Invalid input. Disbursement ID is required.');
            }

            // Validate input fields
            $updateFields = [];
            $updateParams = [];

            // Coerce and validate ID
            $id = filter_var($input['id'], FILTER_VALIDATE_INT);
            if ($id === false || $id <= 0) {
                throw new Exception('Invalid disbursement ID.');
            }

            // Validate and prepare fields for update
            if (isset($input['payee'])) {
                $updateFields[] = "payee = ?";
                $updateParams[] = $input['payee'];
            }

            if (isset($input['amount'])) {
                $amount = formatCurrencyForDB($input['amount']);
                if ($amount <= 0) {
                    throw new Exception('Invalid amount. Must be a positive number.');
                }
                $updateFields[] = "amount = ?";
                $updateParams[] = $amount;
            }

            if (isset($input['category'])) {
                $validCategories = ['Operations', 'Marketing', 'Capital', 'Maintenance'];
                if (!in_array($input['category'], $validCategories)) {
                    throw new Exception('Invalid category.');
                }
                $updateFields[] = "category = ?";
                $updateParams[] = $input['category'];
            }

            if (isset($input['payment_method'])) {
                $validPaymentMethods = ['cash', 'check', 'bank_transfer', 'credit_card'];
                if (!in_array($input['payment_method'], $validPaymentMethods)) {
                    throw new Exception('Invalid payment method.');
                }
                $updateFields[] = "payment_method = ?";
                $updateParams[] = $input['payment_method'];
            }

            if (isset($input['description'])) {
                $updateFields[] = "description = ?";
                $updateParams[] = $input['description'];
            }

            if (isset($input['status'])) {
                $validStatuses = ['pending', 'approved', 'completed', 'rejected'];
                if (!in_array($input['status'], $validStatuses)) {
                    throw new Exception('Invalid status.');
                }
                $updateFields[] = "status = ?";
                $updateParams[] = $input['status'];
            }

            // If no fields to update
            if (empty($updateFields)) {
                throw new Exception('No fields to update.');
            }

            // Start transaction for safety
            $db->beginTransaction();

            // Ensure row exists and lock it
            $checkStmt = $db->prepare('SELECT id FROM disbursements WHERE id = ? FOR UPDATE');
            $checkStmt->execute([$id]);
            if (!$checkStmt->fetch()) {
                $db->rollBack();
                throw new Exception('No disbursement found with the given ID.');
            }

            // Add ID to params
            $updateParams[] = $id;

            // Prepare and execute update query with LIMIT 1 for extra safety
            $query = "UPDATE disbursements SET " . implode(', ', $updateFields) . " WHERE id = ? LIMIT 1";
            $stmt = $db->prepare($query);
            $stmt->execute($updateParams);

            $db->commit();

            // Return success response
            echo json_encode([
                'success' => true,
                'message' => 'Disbursement updated successfully'
            ]);
            break;

        case 'DELETE':
            // Delete existing disbursement (archive first, no explicit transaction to avoid DDL auto-commit issues)
            if (!$input || empty($input['id'])) {
                throw new Exception('Invalid input. Disbursement ID is required.');
            }

            $id = filter_var($input['id'], FILTER_VALIDATE_INT);
            if ($id === false || $id <= 0) {
                throw new Exception('Invalid disbursement ID.');
            }

            // Ensure archive table exists BEFORE any DML
            $ensureArchiveTable($db);

            // Archive via INSERT ... SELECT
            $archiveSql = "INSERT INTO disbursements_archive (
                    original_id, transaction_id, payee, amount, category, description, status, payment_method, check_number, bank_reference, approved_by, approved_at, created_by, created_at, updated_at, deleted_by
                )
                SELECT id, transaction_id, payee, amount, category, description, status, payment_method, check_number, bank_reference, approved_by, approved_at, created_by, created_at, updated_at, :deleted_by
                FROM disbursements WHERE id = :id LIMIT 1";
            $archiveStmt = $db->prepare($archiveSql);
            $archiveStmt->execute([
                ':deleted_by' => $_SESSION['user_id'] ?? null,
                ':id' => $id
            ]);

            if ($archiveStmt->rowCount() === 0) {
                throw new Exception('No disbursement found with the given ID.');
            }

            // Delete original row
            $deleteStmt = $db->prepare('DELETE FROM disbursements WHERE id = ? LIMIT 1');
            $deleteStmt->execute([$id]);

            echo json_encode([
                'success' => true,
                'message' => 'Disbursement archived and deleted successfully'
            ]);
            break;

        default:
            throw new Exception('Invalid request method');
    }
    
} catch (Exception $e) {
    // Log error
    error_log("Disbursement API Error: " . $e->getMessage());
    
    // Return error response
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage(),
        'method' => $_SERVER['REQUEST_METHOD']
    ]);
}
exit;
?>
