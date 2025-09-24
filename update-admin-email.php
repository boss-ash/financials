<?php
require_once 'config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Update admin email to Gmail
    $new_email = 'admin@gmail.com'; // Change this to your preferred Gmail
    
    $query = "UPDATE users SET email = ? WHERE username = 'admin'";
    $stmt = $db->prepare($query);
    $result = $stmt->execute([$new_email]);
    
    if ($result) {
        echo "<h2>✅ Admin Email Updated Successfully!</h2>";
        echo "<p><strong>New Email:</strong> {$new_email}</p>";
        
        // Verify the update
        $verifyQuery = "SELECT username, email, first_name, last_name FROM users WHERE username = 'admin'";
        $verifyStmt = $db->prepare($verifyQuery);
        $verifyStmt->execute();
        $user = $verifyStmt->fetch();
        
        if ($user) {
            echo "<h3>Updated Admin Information:</h3>";
            echo "<ul>";
            echo "<li><strong>Username:</strong> " . htmlspecialchars($user['username']) . "</li>";
            echo "<li><strong>Email:</strong> " . htmlspecialchars($user['email']) . "</li>";
            echo "<li><strong>Name:</strong> " . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . "</li>";
            echo "</ul>";
        }
        
        echo "<p><a href='login.php'>← Test Login with 2FA</a></p>";
        
    } else {
        echo "<h2>❌ Failed to update email</h2>";
    }
    
} catch (Exception $e) {
    echo "<h2>❌ Error: " . $e->getMessage() . "</h2>";
}
?>



