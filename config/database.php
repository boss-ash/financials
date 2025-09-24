<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'financial_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $charset = DB_CHARSET;
    public $conn;

    public function getConnection() {
        $this->conn = null;
        
        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        
        return $this->conn;
    }

    /**
     * Add a new disbursement to the database
     * 
     * @param array $data Disbursement data
     * @return array Response with success status and message
     */
    public function addDisbursement($data) {
        // Input validation
        $requiredFields = ['payee', 'amount', 'category', 'payment_method'];
        foreach ($requiredFields as $field) {
            if (empty($data[$field])) {
                return [
                    'success' => false, 
                    'message' => "Missing required field: $field"
                ];
            }
        }

        // Validate amount
        if (!is_numeric($data['amount']) || $data['amount'] <= 0) {
            return [
                'success' => false, 
                'message' => "Invalid amount. Must be a positive number."
            ];
        }

        try {
            // Generate unique transaction ID
            $transaction_id = 'DISB' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

            // Prepare SQL statement
            $query = "INSERT INTO disbursements (
                transaction_id, 
                payee, 
                amount, 
                category, 
                description, 
                payment_method, 
                created_by,
                status
            ) VALUES (
                :transaction_id, 
                :payee, 
                :amount, 
                :category, 
                :description, 
                :payment_method, 
                :created_by,
                :status
            )";

            // Get database connection
            $conn = $this->getConnection();

            // Prepare and execute statement
            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':transaction_id' => $transaction_id,
                ':payee' => $data['payee'],
                ':amount' => $data['amount'],
                ':category' => $data['category'],
                ':description' => $data['description'] ?? '',
                ':payment_method' => $data['payment_method'],
                ':created_by' => $data['user_id'] ?? null,
                ':status' => 'pending' // Default status
            ]);

            // Return success response
            return [
                'success' => true, 
                'message' => 'Disbursement added successfully',
                'transaction_id' => $transaction_id
            ];

        } catch (PDOException $e) {
            // Log error (in a real application, use proper logging)
            error_log("Disbursement add error: " . $e->getMessage());

            // Return error response
            return [
                'success' => false, 
                'message' => 'Failed to add disbursement: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get disbursements with optional filtering
     * 
     * @param array $filters Optional filters for querying disbursements
     * @return array List of disbursements
     */
    public function getDisbursements($filters = []) {
        try {
            $conn = $this->getConnection();
            
            // Base query
            $query = "SELECT * FROM disbursements WHERE 1=1";
            $params = [];

            // Add filters
            if (!empty($filters['status'])) {
                $query .= " AND status = :status";
                $params[':status'] = $filters['status'];
            }

            if (!empty($filters['payee'])) {
                $query .= " AND payee LIKE :payee";
                $params[':payee'] = '%' . $filters['payee'] . '%';
            }

            // Add sorting
            $query .= " ORDER BY created_at DESC";

            // Prepare and execute
            $stmt = $conn->prepare($query);
            $stmt->execute($params);

            return [
                'success' => true,
                'data' => $stmt->fetchAll()
            ];

        } catch (PDOException $e) {
            error_log("Get disbursements error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to retrieve disbursements: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Update an existing disbursement
     * 
     * @param int $id Disbursement ID
     * @param array $data Updated disbursement data
     * @return array Response with success status and message
     */
    public function updateDisbursement($id, $data) {
        try {
            $conn = $this->getConnection();

            $query = "UPDATE disbursements SET 
                payee = :payee, 
                amount = :amount, 
                category = :category, 
                description = :description, 
                payment_method = :payment_method,
                status = :status
                WHERE id = :id";

            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':payee' => $data['payee'],
                ':amount' => $data['amount'],
                ':category' => $data['category'],
                ':description' => $data['description'] ?? '',
                ':payment_method' => $data['payment_method'],
                ':status' => $data['status'] ?? 'pending',
                ':id' => $id
            ]);

            return [
                'success' => true,
                'message' => 'Disbursement updated successfully'
            ];

        } catch (PDOException $e) {
            error_log("Update disbursement error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to update disbursement: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Delete a disbursement
     * 
     * @param int $id Disbursement ID to delete
     * @return array Response with success status and message
     */
    public function deleteDisbursement($id) {
        try {
            $conn = $this->getConnection();

            $query = "DELETE FROM disbursements WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->execute([':id' => $id]);

            return [
                'success' => true,
                'message' => 'Disbursement deleted successfully'
            ];

        } catch (PDOException $e) {
            error_log("Delete disbursement error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to delete disbursement: ' . $e->getMessage()
            ];
        }
    }
}
?>
