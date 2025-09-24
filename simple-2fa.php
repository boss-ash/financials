<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error_message = '';
$success_message = '';

// Check if user_id is in session (from login step)
if (!isset($_SESSION['temp_user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['temp_user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pin_code = trim($_POST['pin_code'] ?? '');
    
    if (empty($pin_code)) {
        $error_message = 'Please enter the PIN code';
    } elseif ($pin_code !== '6154') {
        $error_message = 'Incorrect PIN code. Please try again.';
    } else {
        // Set a session variable to indicate successful PIN entry (optional)
        $_SESSION['pin_verified'] = true;
        header('Location: index.php');
        exit();
    }
}

// Get user info and current PIN
try {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT username, email, first_name FROM users WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch();
    
} catch (Exception $e) {
    $user_info = null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2FA PIN - Hotel Financial Management System</title>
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
        
        .pin-container {
            background: white;
            padding: 3rem;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        
        .pin-header {
            margin-bottom: 2rem;
        }
        
        .pin-header h1 {
            color: #1e293b;
            margin-bottom: 0.5rem;
            font-size: 1.875rem;
        }
        
        .pin-header p {
            color: #64748b;
            font-size: 0.875rem;
        }
        
        .user-info {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 2rem;
            font-size: 0.875rem;
            color: #0369a1;
        }
        
        .pin-display {
            background: linear-gradient(135deg, #1e40af, #3b82f6);
            color: white;
            font-size: 3rem;
            font-weight: bold;
            padding: 2rem;
            border-radius: 16px;
            margin: 2rem 0;
            letter-spacing: 0.5rem;
            font-family: 'Courier New', monospace;
            box-shadow: 0 10px 30px rgba(30, 64, 175, 0.3);
        }
        
        .pin-input-container {
            position: relative;
            margin-bottom: 2rem;
        }
        
        .pin-input {
            width: 100%;
            padding: 1rem;
            border: 2px solid #d1d5db;
            border-radius: 8px;
            font-size: 1.5rem;
            text-align: center;
            letter-spacing: 0.5rem;
            font-weight: bold;
            font-family: 'Courier New', monospace;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        
        .pin-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .btn-verify {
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
        
        .btn-verify:hover {
            background: linear-gradient(135deg, #2563eb, #1e3a8a);
            transform: translateY(-1px);
        }
        
        .btn-refresh {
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
        
        .btn-refresh:hover {
            background: #f9fafb;
            border-color: #9ca3af;
        }
        
        .error-message {
            background: #fee2e2;
            color: #dc2626;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }
        
        .success-message {
            background: #d1fae5;
            color: #065f46;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }
        
        .back-to-login {
            text-align: center;
            margin-top: 2rem;
        }
        
        .back-to-login a {
            color: #6b7280;
            text-decoration: none;
            font-size: 0.875rem;
            transition: color 0.2s ease;
        }
        
        .back-to-login a:hover {
            color: #374151;
            text-decoration: underline;
        }
        
        .pin-timer {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            color: #92400e;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <div class="pin-container">
        <div class="pin-header">
            <h1><i class="fas fa-shield-alt"></i> 2FA PIN</h1>
            <p>Enter the 4-digit PIN code below</p>
        </div>
        
        <?php if ($user_info): ?>
        <div class="user-info">
            <strong>Verifying login for:</strong><br>
            <?php 
            $full_name = trim($user_info['first_name'] . ' ' . ($user_info['last_name'] ?? ''));
            echo htmlspecialchars($full_name ?: $user_info['username']); 
            ?><br>
            <small><?php echo htmlspecialchars($user_info['email']); ?></small>
        </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="pin-input-container">
                <input type="text" 
                       id="pin_code" 
                       name="pin_code" 
                       class="pin-input" 
                       placeholder="0000" 
                       maxlength="4" 
                       pattern="[0-9]{4}" 
                       required 
                       autocomplete="off">
            </div>
            
            <button type="submit" class="btn-verify">
                <i class="fas fa-check"></i> Verify PIN
            </button>
        </form>
        
        <div class="back-to-login">
            <a href="login.php">Back to Login</a>
        </div>
    </div>
    
    <script>
        // Auto-format PIN input (only numbers, max 4 digits)
        document.getElementById('pin_code').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 4);
        });
    </script>
</body>
</html>
