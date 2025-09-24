<?php
require_once 'config/database.php';

$message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_email = trim($_POST['new_email'] ?? '');
    
    if (empty($new_email)) {
        $error_message = 'Please enter a new email address';
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address';
    } else {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // Update admin email
            $query = "UPDATE users SET email = ? WHERE username = 'admin'";
            $stmt = $db->prepare($query);
            $result = $stmt->execute([$new_email]);
            
            if ($result) {
                $message = "Admin email successfully updated to: {$new_email}";
            } else {
                $error_message = 'Failed to update email address';
            }
            
        } catch (Exception $e) {
            $error_message = 'Error: ' . $e->getMessage();
        }
    }
}

// Get current admin info
try {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT username, email, first_name, last_name FROM users WHERE username = 'admin'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $admin = $stmt->fetch();
} catch (Exception $e) {
    $admin = null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Admin Email</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="email"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        .btn {
            background: #3b82f6;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        .btn:hover {
            background: #2563eb;
        }
        .message {
            background: #d1fae5;
            color: #065f46;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .error {
            background: #fee2e2;
            color: #dc2626;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .current-info {
            background: #f0f9ff;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📧 Change Admin Email Address</h1>
        
        <?php if ($message): ?>
            <div class="message">✅ <?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="error">❌ <?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        
        <?php if ($admin): ?>
        <div class="current-info">
            <h3>Current Admin Information:</h3>
            <p><strong>Username:</strong> <?php echo htmlspecialchars($admin['username']); ?></p>
            <p><strong>Current Email:</strong> <?php echo htmlspecialchars($admin['email']); ?></p>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']); ?></p>
        </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="new_email">New Email Address:</label>
                <input type="email" 
                       id="new_email" 
                       name="new_email" 
                       placeholder="admin@gmail.com" 
                       value="<?php echo htmlspecialchars($_POST['new_email'] ?? ''); ?>" 
                       required>
            </div>
            
            <button type="submit" class="btn">Update Email</button>
        </form>
        
        <hr style="margin: 30px 0;">
        
        <h3>📋 Quick Gmail Options:</h3>
        <p>Click any of these to quickly set a Gmail address:</p>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <button onclick="setEmail('admin@gmail.com')" class="btn" style="background: #ea4335;">admin@gmail.com</button>
            <button onclick="setEmail('admin.hotel@gmail.com')" class="btn" style="background: #ea4335;">admin.hotel@gmail.com</button>
            <button onclick="setEmail('hotel.financials@gmail.com')" class="btn" style="background: #ea4335;">hotel.financials@gmail.com</button>
        </div>
        
        <hr style="margin: 30px 0;">
        
        <p><a href="login.php">← Back to Login</a> | <a href="test-email.php">Test Email System</a></p>
    </div>
    
    <script>
        function setEmail(email) {
            document.getElementById('new_email').value = email;
        }
    </script>
</body>
</html>



