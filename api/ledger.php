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

    // Ensure archive tables exist (idempotent)
    $ensureArchiveTables = function(PDO $db) {
        $db->exec(
            "CREATE TABLE IF NOT EXISTS journal_entries_archive (
                id INT(11) NOT NULL AUTO_INCREMENT,
                original_id INT(11) NOT NULL,
                entry_number VARCHAR(50) NOT NULL,
                description TEXT NOT NULL,
                entry_date DATE NOT NULL,
                total_debit DECIMAL(15,2) NOT NULL,
                total_credit DECIMAL(15,2) NOT NULL,
                created_by INT(11) NOT NULL,
                created_at TIMESTAMP NULL DEFAULT NULL,
                updated_at TIMESTAMP NULL DEFAULT NULL,
                deleted_by INT(11) DEFAULT NULL,
                deleted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY original_id (original_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
        $db->exec(
            "CREATE TABLE IF NOT EXISTS journal_entry_lines_archive (
                id INT(11) NOT NULL AUTO_INCREMENT,
                original_id INT(11) NOT NULL,
                original_journal_entry_id INT(11) NOT NULL,
                account_id INT(11) NOT NULL,
                debit_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
                credit_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
                description TEXT DEFAULT NULL,
                PRIMARY KEY (id),
                KEY original_id (original_id),
                KEY original_journal_entry_id (original_journal_entry_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
    };
    
    switch ($method) {
        case 'GET':
            // Return archived ledger entries when requested
            if (!empty($_GET['archived'])) {
                $ensureArchiveTables($db);
                $q = "SELECT id, original_id, entry_number, description, entry_date, total_debit, total_credit, deleted_at FROM journal_entries_archive ORDER BY deleted_at DESC LIMIT 200";
                $st = $db->prepare($q);
                $st->execute();
                $rows = $st->fetchAll();
                echo json_encode(['success' => true, 'data' => $rows]);
                break;
            }
            // Get ledger entries grouped per journal entry (debit and credit in one row)
            $query = "SELECT 
              je.id,
              je.entry_number,
              je.description,
              je.entry_date,
              je.created_by,
              u.first_name,
              u.last_name,
              debit_line.account_id AS debit_account_id,
              coa_debit.account_name AS debit_account_name,
              debit_line.debit_amount,
              credit_line.account_id AS credit_account_id,
              coa_credit.account_name AS credit_account_name,
              credit_line.credit_amount
            FROM journal_entries je
            LEFT JOIN users u ON je.created_by = u.id
            LEFT JOIN journal_entry_lines debit_line ON je.id = debit_line.journal_entry_id AND debit_line.debit_amount > 0
            LEFT JOIN chart_of_accounts coa_debit ON debit_line.account_id = coa_debit.id
            LEFT JOIN journal_entry_lines credit_line ON je.id = credit_line.journal_entry_id AND credit_line.credit_amount > 0
            LEFT JOIN chart_of_accounts coa_credit ON credit_line.account_id = coa_credit.id
            WHERE 1=1";
            $params = [];
            if (isset($_GET['start_date']) && !empty($_GET['start_date'])) {
                $query .= " AND je.entry_date >= ?";
                $params[] = $_GET['start_date'];
            }
            if (isset($_GET['end_date']) && !empty($_GET['end_date'])) {
                $query .= " AND je.entry_date <= ?";
                $params[] = $_GET['end_date'];
            }
            $query .= " ORDER BY je.entry_date DESC, je.id DESC";
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $entries = $stmt->fetchAll();
            echo json_encode(['success' => true, 'data' => $entries]);
            break;
            
        case 'POST':
            // Archive actions
            if (!empty($input['action'])) {
                $ensureArchiveTables($db);
                if ($input['action'] === 'restore_archived') {
                    $archiveId = isset($input['archive_id']) ? (int)$input['archive_id'] : 0;
                    if ($archiveId <= 0) { throw new Exception('Invalid archived ID'); }
                    // Fetch archived header
                    $h = $db->prepare('SELECT * FROM journal_entries_archive WHERE id = ?');
                    $h->execute([$archiveId]);
                    $header = $h->fetch(PDO::FETCH_ASSOC);
                    if (!$header) { throw new Exception('Archived entry not found'); }
                    // Insert header back
                    $insH = $db->prepare('INSERT INTO journal_entries (entry_number, description, entry_date, total_debit, total_credit, created_by) VALUES (?, ?, ?, ?, ?, ?)');
                    $insH->execute([$header['entry_number'], $header['description'], $header['entry_date'], $header['total_debit'], $header['total_credit'], $header['created_by']]);
                    $newId = $db->lastInsertId();
                    // Restore lines
                    $l = $db->prepare('SELECT * FROM journal_entry_lines_archive WHERE original_journal_entry_id = ?');
                    $l->execute([$header['original_id']]);
                    $lines = $l->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($lines as $line) {
                        $insL = $db->prepare('INSERT INTO journal_entry_lines (journal_entry_id, account_id, debit_amount, credit_amount, description) VALUES (?, ?, ?, ?, ?)');
                        $insL->execute([$newId, $line['account_id'], $line['debit_amount'], $line['credit_amount'], $line['description']]);
                    }
                    // Remove from archive
                    $db->prepare('DELETE FROM journal_entry_lines_archive WHERE original_journal_entry_id = ?')->execute([$header['original_id']]);
                    $db->prepare('DELETE FROM journal_entries_archive WHERE id = ?')->execute([$archiveId]);
                    echo json_encode(['success' => true, 'message' => 'Ledger entry restored successfully']);
                    break;
                }
                if ($input['action'] === 'delete_archived') {
                    $archiveId = isset($input['archive_id']) ? (int)$input['archive_id'] : 0;
                    if ($archiveId <= 0) { throw new Exception('Invalid archived ID'); }
                    // Find original id to clean lines
                    $h = $db->prepare('SELECT original_id FROM journal_entries_archive WHERE id = ?');
                    $h->execute([$archiveId]);
                    $orig = $h->fetch(PDO::FETCH_ASSOC);
                    if ($orig) {
                        $db->prepare('DELETE FROM journal_entry_lines_archive WHERE original_journal_entry_id = ?')->execute([$orig['original_id']]);
                    }
                    $del = $db->prepare('DELETE FROM journal_entries_archive WHERE id = ?');
                    $del->execute([$archiveId]);
                    if ($del->rowCount() === 0) { throw new Exception('Archived record not found'); }
                    echo json_encode(['success' => true, 'message' => 'Archived ledger entry deleted']);
                    break;
                }
            }
            // Create new journal entry with two lines (debit and credit)
            if (!verifyCSRFToken($input['csrf_token'] ?? '')) {
                throw new Exception('Invalid CSRF token');
            }

            $debitAccountId = isset($input['debit_account_id']) ? (int)$input['debit_account_id'] : 0;
            $creditAccountId = isset($input['credit_account_id']) ? (int)$input['credit_account_id'] : 0;
            $debit = formatCurrencyForDB($input['debit_amount'] ?? 0);
            $credit = formatCurrencyForDB($input['credit_amount'] ?? 0);

            if ($debitAccountId <= 0 || $creditAccountId <= 0) {
                throw new Exception('Debit and credit accounts are required');
            }
            if (abs($debit - $credit) > 0.0001) {
                throw new Exception('Debit and Credit must be equal');
            }

            $db->beginTransaction();

            try {
                // Generate entry number
                $entry_number = 'JE' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

                // Create journal entry
                $query = "INSERT INTO journal_entries (entry_number, description, entry_date, total_debit, total_credit, created_by) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $db->prepare($query);
                $stmt->execute([
                    $entry_number,
                    $input['description'],
                    $input['entry_date'],
                    $debit,
                    $credit,
                    $_SESSION['user_id']
                ]);

                $journal_entry_id = $db->lastInsertId();

                // Create debit line
                $query = "INSERT INTO journal_entry_lines (journal_entry_id, account_id, debit_amount, credit_amount, description) VALUES (?, ?, ?, 0, ?)";
                $stmt = $db->prepare($query);
                $stmt->execute([
                    $journal_entry_id,
                    $debitAccountId,
                    $debit,
                    $input['description']
                ]);

                // Create credit line
                $query = "INSERT INTO journal_entry_lines (journal_entry_id, account_id, debit_amount, credit_amount, description) VALUES (?, ?, 0, ?, ?)";
                $stmt = $db->prepare($query);
                $stmt->execute([
                    $journal_entry_id,
                    $creditAccountId,
                    $credit,
                    $input['description']
                ]);

                $db->commit();

                logActivity('ledger_entry_created', "Created journal entry {$entry_number}");

                echo json_encode(['success' => true, 'message' => 'Ledger entry created successfully']);

            } catch (Exception $e) {
                $db->rollBack();
                throw $e;
            }
            break;
            
        case 'PUT':
            // Update journal entry and optionally its first line
            if (!verifyCSRFToken($input['csrf_token'] ?? '')) {
                throw new Exception('Invalid CSRF token');
            }

            $db->beginTransaction();
            try {
                $query = "UPDATE journal_entries SET description = ?, entry_date = ?, total_debit = ?, total_credit = ? WHERE id = ?";
                $stmt = $db->prepare($query);
                $stmt->execute([
                    $input['description'],
                    $input['entry_date'],
                    formatCurrencyForDB($input['debit_amount']),
                    formatCurrencyForDB($input['credit_amount']),
                    $input['id']
                ]);

                // If account and amounts provided, update one corresponding line
                if (isset($input['account_id']) || isset($input['debit_amount']) || isset($input['credit_amount'])) {
                    // Update the first line for this journal entry
                    $lineUpdate = "UPDATE journal_entry_lines SET account_id = COALESCE(?, account_id), debit_amount = COALESCE(?, debit_amount), credit_amount = COALESCE(?, credit_amount), description = COALESCE(?, description) WHERE journal_entry_id = ? LIMIT 1";
                    $lineStmt = $db->prepare($lineUpdate);
                    $lineStmt->execute([
                        $input['account_id'] ?? null,
                        isset($input['debit_amount']) ? formatCurrencyForDB($input['debit_amount']) : null,
                        isset($input['credit_amount']) ? formatCurrencyForDB($input['credit_amount']) : null,
                        $input['description'] ?? null,
                        $input['id']
                    ]);
                }

                $db->commit();

                logActivity('ledger_entry_updated', "Updated journal entry ID {$input['id']}");
                echo json_encode(['success' => true, 'message' => 'Ledger entry updated successfully']);
            } catch (Exception $e) {
                $db->rollBack();
                throw $e;
            }
            break;
            
        case 'DELETE':
            // Delete journal entry (archive header and lines first)
            if (!verifyCSRFToken($input['csrf_token'] ?? '')) {
                throw new Exception('Invalid CSRF token');
            }
            $id = isset($input['id']) ? (int)$input['id'] : 0;
            if ($id <= 0) { throw new Exception('Invalid ledger entry ID'); }

            $ensureArchiveTables($db);

            // Archive header
            $archiveH = $db->prepare("INSERT INTO journal_entries_archive (original_id, entry_number, description, entry_date, total_debit, total_credit, created_by, created_at, updated_at, deleted_by)
                SELECT id, entry_number, description, entry_date, total_debit, total_credit, created_by, created_at, NULL, :deleted_by FROM journal_entries WHERE id = :id LIMIT 1");
            $archiveH->execute([':deleted_by' => $_SESSION['user_id'] ?? null, ':id' => $id]);
            if ($archiveH->rowCount() === 0) { throw new Exception('Ledger entry not found'); }

            // Archive lines
            $archiveL = $db->prepare("INSERT INTO journal_entry_lines_archive (original_id, original_journal_entry_id, account_id, debit_amount, credit_amount, description)
                SELECT id, journal_entry_id, account_id, debit_amount, credit_amount, description FROM journal_entry_lines WHERE journal_entry_id = ?");
            $archiveL->execute([$id]);

            // Delete lines then header
            $db->prepare('DELETE FROM journal_entry_lines WHERE journal_entry_id = ?')->execute([$id]);
            $db->prepare('DELETE FROM journal_entries WHERE id = ?')->execute([$id]);

            logActivity('ledger_entry_archived', "Archived and deleted journal entry ID {$id}");
            echo json_encode(['success' => true, 'message' => 'Ledger entry archived and deleted successfully']);
            break;
            
        default:
            throw new Exception('Method not allowed');
    }
    
} catch (Exception $e) {
    if (isset($db)) {
        $db->rollBack();
    }
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
