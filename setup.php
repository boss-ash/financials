<?php
require_once 'config/database.php';

// Check if admin user already exists
try {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT COUNT(*) as count FROM users WHERE username = 'admin'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch();
    
    if ($result['count'] > 0) {
        echo "Admin user already exists. Setup complete!";
        exit();
    }
    
    // Create admin user
    $password_hash = password_hash('password', PASSWORD_DEFAULT);
    
    $query = "INSERT INTO users (username, email, password_hash, first_name, last_name, role, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $db->prepare($query);
    $stmt->execute([
        'admin',
        'admin@financials.com',
        $password_hash,
        'Admin',
        'User',
        'admin',
        1
    ]);
    
    echo "Setup completed successfully!<br>";
    echo "Admin credentials:<br>";
    echo "Username: admin<br>";
    echo "Password: password<br>";
    echo "<br><a href='login.php'>Go to Login</a>";
    
} catch (Exception $e) {
    echo "Setup failed: " . $e->getMessage();
}
?>
