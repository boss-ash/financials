<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$message = '';
$error_message = '';
$token = $_GET['token'] ?? '';
$valid_token = false;

// Validate token
if ($token) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT email FROM password_resets WHERE token = ? AND expires_at > NOW() AND used = 0";
        $stmt = $db->prepare($query);
        $stmt->execute([$token]);
        
        if ($reset = $stmt->fetch()) {
            $valid_token = true;
            $email = $reset['email'];
        } else {
            $error_message = 'Invalid or expired reset token.';
        }
    } catch (Exception $e) {
        $error_message = 'An error occurred. Please try again.';
        error_log("Reset password token validation error: " . $e->getMessage());
    }
} else {
    $error_message = 'No reset token provided.';
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $valid_token) {
    $new_password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($new_password) || empty($confirm_password)) {
        $error_message = 'Please fill in all fields';
    } elseif (strlen($new_password) < 6) {
        $error_message = 'Password must be at least 6 characters long';
    } elseif ($new_password !== $confirm_password) {
        $error_message = 'Passwords do not match';
    } else {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // Update password
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $updateQuery = "UPDATE users SET password_hash = ? WHERE email = ?";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->execute([$password_hash, $email]);
            
            // Mark token as used
            $markUsedQuery = "UPDATE password_resets SET used = 1 WHERE token = ?";
            $markUsedStmt = $db->prepare($markUsedQuery);
            $markUsedStmt->execute([$token]);
            
            // Log password reset
            logActivity('password_reset_completed', "Password reset completed for email: {$email}");
            
            $message = 'Password has been reset successfully. You can now login with your new password.';
            $valid_token = false; // Hide the form
        } catch (Exception $e) {
            $error_message = 'An error occurred. Please try again.';
            error_log("Password reset error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Hotel Financial Management System</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
        }
        
        .reset-container {
            background: white;
            padding: 3rem;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 400px;
        }
        
        .reset-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .reset-header h1 {
            color: #1e293b;
            margin-bottom: 0.5rem;
            font-size: 1.875rem;
        }
        
        .reset-header p {
            color: #64748b;
            font-size: 0.875rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #374151;
        }
        
        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.875rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .btn-reset {
            width: 100%;
            padding: 0.75rem;
            background: linear-gradient(135deg, #3b82f6, #1e40af);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .btn-reset:hover {
            background: linear-gradient(135deg, #2563eb, #1e3a8a);
            transform: translateY(-1px);
        }
        
        .btn-back {
            width: 100%;
            padding: 0.75rem;
            background: transparent;
            color: #6b7280;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-top: 1rem;
        }
        
        .btn-back:hover {
            background: #f9fafb;
            border-color: #9ca3af;
        }
        
        .message {
            background: #d1fae5;
            color: #065f46;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }
        
        .error-message {
            background: #fee2e2;
            color: #dc2626;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }
        
        .password-requirements {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            font-size: 0.875rem;
            color: #0369a1;
        }
        
        .password-requirements h4 {
            margin: 0 0 0.5rem 0;
            font-size: 0.875rem;
            font-weight: 600;
        }
        
        .password-requirements ul {
            margin: 0;
            padding-left: 1.25rem;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="reset-header">
            <h1><i class="fas fa-lock"></i> Reset Password</h1>
            <p>Enter your new password below</p>
        </div>
        
        <?php if ($message): ?>
            <div class="message">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($valid_token && !$message): ?>
        <div class="password-requirements">
            <h4>Password Requirements:</h4>
            <ul>
                <li>At least 6 characters long</li>
                <li>Use a combination of letters and numbers</li>
                <li>Avoid common passwords</li>
            </ul>
        </div>
        
        <form method="POST" action="">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            
            <div class="form-group">
                <label for="password">New Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            
            <button type="submit" class="btn-reset">
                <i class="fas fa-save"></i> Reset Password
            </button>
        </form>
        <?php endif; ?>
        
        <button onclick="window.location.href='login.php'" class="btn-back">
            <i class="fas fa-arrow-left"></i> Back to Login
        </button>
    </div>
</body>
</html>
