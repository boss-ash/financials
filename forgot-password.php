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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    $captcha_input = strtoupper(trim($_POST['captcha_input'] ?? ''));
    $captcha_answer = strtoupper(trim($_POST['captcha_answer'] ?? ''));
    
    if (empty($email)) {
        $error_message = 'Please enter your email address';
    } elseif (empty($captcha_input)) {
        $error_message = 'Please enter the security code';
    } elseif ($captcha_input !== $captcha_answer) {
        $error_message = 'Security code is incorrect. Please try again.';
    } else {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // Check if email exists
            $query = "SELECT id, username, email, first_name, last_name FROM users WHERE email = ? AND is_active = 1";
            $stmt = $db->prepare($query);
            $stmt->execute([$email]);
            
            if ($user = $stmt->fetch()) {
                // Generate reset token
                $token = bin2hex(random_bytes(32));
                $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Store reset token in database
                $insertQuery = "INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)";
                $insertStmt = $db->prepare($insertQuery);
                $insertStmt->execute([$email, $token, $expires_at]);
                
                // Log password reset request
                logActivity('password_reset_requested', "Password reset requested for email: {$email}");
                
                $message = 'Password reset instructions have been sent to your email address.';
            } else {
                // For security, don't reveal if email exists or not
                $message = 'If an account with that email exists, password reset instructions have been sent.';
            }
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
    <title>Forgot Password - Hotel Financial Management System</title>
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
        
        .forgot-container {
            background: white;
            padding: 3rem;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 400px;
        }
        
        .forgot-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .forgot-header h1 {
            color: #1e293b;
            margin-bottom: 0.5rem;
            font-size: 1.875rem;
        }
        
        .forgot-header p {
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
        .warning-note {
            background: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
            border-radius: 8px;
            padding: 0.75rem 0.9rem;
            margin-top: 1rem;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>
<body>
    <div class="forgot-container">
        <div class="forgot-header">
            <h1><i class="fas fa-key"></i> Forgot Password</h1>
            <p>Enter your email address to reset your password</p>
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
        
        <?php if (!$message): ?>
        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($email ?? ''); ?>">
            </div>
            <!-- CAPTCHA Section -->
            <div class="form-group">
                <label for="captcha">Security Verification</label>
                <div class="captcha-container" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 15px;">
                    <div class="captcha-image-container" style="display: flex; align-items: center; justify-content: center; margin-bottom: 15px; position: relative;">
                        <canvas id="captchaCanvas" width="200" height="60" style="border: 2px solid #d1d5db; border-radius: 6px; background: white; cursor: pointer;"></canvas>
                        <div class="captcha-text" id="captchaText" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); font-family: 'Courier New', monospace; font-size: 24px; font-weight: bold; color: #1f2937; letter-spacing: 3px; pointer-events: none; user-select: none;"></div>
                    </div>
                    <div class="captcha-input-container" style="display: flex; gap: 10px; align-items: center;">
                        <input type="text" id="captchaInput" name="captcha_input" placeholder="Enter the code above" maxlength="6" required style="flex: 1; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; text-align: center; letter-spacing: 2px; font-family: 'Courier New', monospace; font-weight: bold;">
                        <button type="button" class="captcha-refresh" id="captchaRefresh" title="Refresh CAPTCHA" style="padding: 8px 12px; border: 1px solid #d1d5db; background: white; border-radius: 6px; cursor: pointer; transition: all 0.2s ease; color: #6b7280; font-size: 14px;">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                    </div>
                </div>
                <input type="hidden" id="captchaAnswer" name="captcha_answer" value="">
            </div>
            <button type="submit" class="btn-reset">
                <i class="fas fa-paper-plane"></i> Send Reset Instructions
            </button>
        </form>
        <?php endif; ?>
        <div class="warning-note">
            <i class="fas fa-exclamation-triangle"></i>
            <div>
                <strong>Warning:</strong> Request a reset only if you recognize this site. If you don't receive an email within a few minutes, check your Spam folder or contact the administrator.
            </div>
        </div>
        
        <button onclick="window.location.href='login.php'" class="btn-back">
            <i class="fas fa-arrow-left"></i> Back to Login
        </button>
    </div>
</body>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const captchaCanvas = document.querySelector('#captchaCanvas');
    const captchaText = document.querySelector('#captchaText');
    const captchaInput = document.querySelector('#captchaInput');
    const captchaAnswer = document.querySelector('#captchaAnswer');
    const captchaRefresh = document.querySelector('#captchaRefresh');

    let currentCaptchaCode = '';

    function generateCaptchaCode() {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        let result = '';
        for (let i = 0; i < 5; i++) {
            result += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return result;
    }

    function drawCaptcha() {
        const ctx = captchaCanvas.getContext('2d');
        const width = captchaCanvas.width;
        const height = captchaCanvas.height;
        ctx.clearRect(0, 0, width, height);
        currentCaptchaCode = generateCaptchaCode();
        captchaAnswer.value = currentCaptchaCode;
        captchaText.textContent = currentCaptchaCode;
        ctx.fillStyle = '#f8f9fa';
        ctx.fillRect(0, 0, width, height);
        for (let i = 0; i < 8; i++) {
            ctx.strokeStyle = `rgba(${Math.random() * 255}, ${Math.random() * 255}, ${Math.random() * 255}, 0.3)`;
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(Math.random() * width, Math.random() * height);
            ctx.lineTo(Math.random() * width, Math.random() * height);
            ctx.stroke();
        }
        for (let i = 0; i < 50; i++) {
            ctx.fillStyle = `rgba(${Math.random() * 255}, ${Math.random() * 255}, ${Math.random() * 255}, 0.3)`;
            ctx.fillRect(Math.random() * width, Math.random() * height, 1, 1);
        }
        ctx.font = 'bold 24px Arial';
        ctx.fillStyle = '#1f2937';
        for (let i = 0; i < currentCaptchaCode.length; i++) {
            const char = currentCaptchaCode[i];
            const x = 20 + (i * 35);
            const y = 35 + (Math.random() - 0.5) * 10;
            const angle = (Math.random() - 0.5) * 0.5;
            ctx.save();
            ctx.translate(x, y);
            ctx.rotate(angle);
            ctx.fillText(char, 0, 0);
            ctx.restore();
        }
    }

    captchaRefresh.addEventListener('click', (e) => {
        e.preventDefault();
        drawCaptcha();
        captchaInput.value = '';
    });
    captchaCanvas.addEventListener('click', (e) => {
        e.preventDefault();
        drawCaptcha();
        captchaInput.value = '';
    });
    drawCaptcha();
});
</script>
</html>

