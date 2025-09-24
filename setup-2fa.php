<?php
require_once 'config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Create two_factor_auth table
    $sql = "CREATE TABLE IF NOT EXISTS two_factor_auth (
        id int(11) NOT NULL AUTO_INCREMENT,
        user_id int(11) NOT NULL,
        pin_code varchar(6) NOT NULL,
        expires_at timestamp NOT NULL,
        used tinyint(1) DEFAULT 0,
        created_at timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (id),
        KEY user_id (user_id),
        KEY pin_code (pin_code),
        KEY expires_at (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    
    $db->exec($sql);
    echo "2FA table created successfully!\n";
    
    // Add foreign key constraint
    try {
        $fkSql = "ALTER TABLE two_factor_auth ADD CONSTRAINT fk_two_factor_auth_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE";
        $db->exec($fkSql);
        echo "Foreign key constraint added successfully!\n";
    } catch (Exception $e) {
        echo "Foreign key constraint already exists or failed to add.\n";
    }
    
    // Show table structure
    $result = $db->query("DESCRIBE two_factor_auth");
    echo "\n2FA Table structure:\n";
    while ($row = $result->fetch()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
    
    echo "\n✅ 2FA system setup complete!\n";
    echo "\n📧 Email Configuration Required:\n";
    echo "1. Update config/email.php with your Gmail credentials\n";
    echo "2. Enable 2-factor authentication on your Gmail account\n";
    echo "3. Generate an App Password for this application\n";
    echo "4. Replace SMTP_USERNAME and SMTP_PASSWORD in config/email.php\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>



