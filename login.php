<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $captcha_input = strtoupper(trim($_POST['captcha_input'] ?? ''));
    $captcha_answer = strtoupper(trim($_POST['captcha_answer'] ?? ''));
    
    if (empty($username) || empty($password)) {
        $error_message = 'Please fill in all fields';
    } elseif (empty($captcha_input)) {
        $error_message = 'Please enter the security code';
    } elseif ($captcha_input !== $captcha_answer) {
        $error_message = 'Security code is incorrect. Please try again.';
    } else {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            $query = "SELECT id, username, email, password_hash, first_name, last_name, role FROM users WHERE username = ? AND is_active = 1";
            $stmt = $db->prepare($query);
            $stmt->execute([$username]);
            
            if ($user = $stmt->fetch()) {
                if (password_verify($password, $user['password_hash'])) {
                    // Ensure session is started
                    if (session_status() === PHP_SESSION_NONE) {
                        session_start();
                    }
                    
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['last_name'] = $user['last_name'];
                    $_SESSION['role'] = $user['role'];
                    
                    // Log login activity
                    logActivity('user_login', "User {$username} logged in");
                    
                    header('Location: pin-code.php');
                    exit();
                } else {
                    $error_message = 'Invalid username or password';
                }
            } else {
                $error_message = 'Invalid username or password';
            }
        } catch (Exception $e) {
            $error_message = 'Login failed. Please try again.';
            error_log("Login error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hotel Financial Management System</title>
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
        
        .login-container {
            background: white;
            padding: 3rem;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 400px;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .login-header h1 {
            color: #1e293b;
            margin-bottom: 0.5rem;
            font-size: 1.875rem;
        }
        
        .login-header p {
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
        
        .password-input-container {
            position: relative;
        }
        
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6b7280;
            font-size: 16px;
            transition: color 0.2s ease;
            z-index: 10;
        }
        
        .password-toggle:hover {
            color: #374151;
        }
        
        .password-toggle.active {
            color: #3b82f6;
        }
        
        .captcha-container {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px;
        }
        
        .captcha-image-container {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            position: relative;
        }
        
        #captchaCanvas {
            border: 2px solid #d1d5db;
            border-radius: 6px;
            background: white;
            cursor: pointer;
        }
        
        .captcha-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-family: 'Courier New', monospace;
            font-size: 24px;
            font-weight: bold;
            color: #1f2937;
            letter-spacing: 3px;
            pointer-events: none;
            user-select: none;
        }
        
        .captcha-input-container {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .captcha-input-container input {
            flex: 1;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            text-align: center;
            letter-spacing: 2px;
            font-family: 'Courier New', monospace;
            font-weight: bold;
        }
        
        .captcha-input-container input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .captcha-refresh {
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s ease;
            color: #6b7280;
            font-size: 14px;
        }
        
        .captcha-refresh:hover {
            border-color: #3b82f6;
            color: #3b82f6;
            background: #f0f9ff;
        }
        
        .btn-login {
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
        
        .btn-login:hover {
            background: linear-gradient(135deg, #2563eb, #1e3a8a);
            transform: translateY(-1px);
        }
        
        .error-message {
            background: #fee2e2;
            color: #dc2626;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }
        
        .demo-credentials {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
            font-size: 0.875rem;
            color: #0369a1;
        }
        
        .demo-credentials h4 {
            margin: 0 0 0.5rem 0;
            font-size: 0.875rem;
            font-weight: 600;
        }
        
        .demo-credentials p {
            margin: 0.25rem 0;
        }
        
        .forgot-password-link {
            text-align: center;
            margin-top: 1rem;
        }
        
        .forgot-password-link a {
            color: #3b82f6;
            text-decoration: none;
            font-size: 0.875rem;
            transition: color 0.2s ease;
        }
        
        .forgot-password-link a:hover {
            color: #1e40af;
            text-decoration: underline;
        }
        
        .wrapper {
            position: relative;
            width: 100%;
            max-width: 400px;
            transition: transform 0.5s ease;
        }
        
        .login-form, .forgot-form {
            transition: opacity 0.5s ease, transform 0.5s ease;
        }
        
        .forgot-form {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            opacity: 0;
            transform: translateX(100%);
            pointer-events: none;
        }
        
        .wrapper.animate-forgot .login-form {
            opacity: 0;
            transform: translateX(-100%);
            pointer-events: none;
        }
        
        .wrapper.animate-forgot .forgot-form {
            opacity: 1;
            transform: translateX(0);
            pointer-events: all;
        }
        
        .back-to-login {
            text-align: center;
            margin-top: 1rem;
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
    </style>
</head>
<body>
    <div class="login-container">
        <div class="wrapper" id="wrapper">
            <!-- Login Form -->
            <div class="login-form" id="loginForm">
                <div class="login-header">
                    <h1><i class="fas fa-chart-line"></i> Financials</h1>
                    <p>Hotel Financial Management System</p>
                </div>
                
                <?php if ($error_message): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required value="<?php echo htmlspecialchars($username ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="password-input-container">
                            <input type="password" id="password" name="password" required>
                            <span class="password-toggle" id="passwordToggle">
                                <i class="fas fa-eye" id="passwordIcon"></i>
                            </span>
                        </div>
                    </div>
                    
                    <!-- CAPTCHA Section -->
                    <div class="form-group">
                        <label for="captcha">Security Verification</label>
                        <div class="captcha-container">
                            <div class="captcha-image-container">
                                <canvas id="captchaCanvas" width="200" height="60"></canvas>
                                <div class="captcha-text" id="captchaText"></div>
                            </div>
                            <div class="captcha-input-container">
                                <input type="text" id="captchaInput" name="captcha_input" placeholder="Enter the code above" maxlength="6" required>
                                <button type="button" class="captcha-refresh" id="captchaRefresh" title="Refresh CAPTCHA">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>
                        <input type="hidden" id="captchaAnswer" name="captcha_answer" value="">
                    </div>
                    
                    <button type="submit" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>
                
                <div class="forgot-password-link">
                    <a href="#" id="forgotPasswordLink">Forgot your password?</a>
                </div>
            </div>
            
            <!-- Forgot Password Form -->
            <div class="forgot-form" id="forgotForm">
                <div class="login-header">
                    <h1><i class="fas fa-key"></i> Forgot Password</h1>
                    <p>Enter your email to reset your password</p>
                </div>
                
                <form method="POST" action="forgot-password.php">
                    <div class="form-group">
                        <label for="forgot-email">Email Address</label>
                        <input type="email" id="forgot-email" name="email" required>
                    </div>
                    <!-- CAPTCHA Section (Forgot) -->
                    <div class="form-group">
                        <label for="forgot-captcha">Security Verification</label>
                        <div class="captcha-container">
                            <div class="captcha-image-container">
                                <canvas id="fCaptchaCanvas" width="200" height="60"></canvas>
                                <div class="captcha-text" id="fCaptchaText"></div>
                            </div>
                            <div class="captcha-input-container">
                                <input type="text" id="fCaptchaInput" name="captcha_input" placeholder="Enter the code above" maxlength="6" required>
                                <button type="button" class="captcha-refresh" id="fCaptchaRefresh" title="Refresh CAPTCHA">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>
                        <input type="hidden" id="fCaptchaAnswer" name="captcha_answer" value="">
                    </div>
                    
                    <button type="submit" class="btn-login">
                        <i class="fas fa-paper-plane"></i> Send Reset Link
                    </button>
                    <div class="demo-credentials" style="background:#fef3c7;border-color:#fde68a;color:#b45309;margin-top:12px;">
                        <strong>Warning:</strong> Request a reset only if you recognize this site.
                    </div>
                </form>
                
                <div class="back-to-login">
                    <a href="#" id="backToLoginLink">Back to Login</a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const wrapper = document.querySelector('.wrapper');
        const forgotPasswordLink = document.querySelector('#forgotPasswordLink');
        const backToLoginLink = document.querySelector('#backToLoginLink');
        const passwordToggle = document.querySelector('#passwordToggle');
        const passwordInput = document.querySelector('#password');
        const passwordIcon = document.querySelector('#passwordIcon');
        const captchaCanvas = document.querySelector('#captchaCanvas');
        const captchaText = document.querySelector('#captchaText');
        const captchaInput = document.querySelector('#captchaInput');
        const captchaAnswer = document.querySelector('#captchaAnswer');
        const captchaRefresh = document.querySelector('#captchaRefresh');
        // Forgot form CAPTCHA elements
        const fCaptchaCanvas = document.querySelector('#fCaptchaCanvas');
        const fCaptchaText = document.querySelector('#fCaptchaText');
        const fCaptchaInput = document.querySelector('#fCaptchaInput');
        const fCaptchaAnswer = document.querySelector('#fCaptchaAnswer');
        const fCaptchaRefresh = document.querySelector('#fCaptchaRefresh');

        forgotPasswordLink.addEventListener('click', (e) => {
            e.preventDefault();
            wrapper.classList.add('animate-forgot');
            // ensure forgot captcha is visible/refreshed when switching
            if (fCaptchaCanvas) { drawForgotCaptcha(); fCaptchaInput.value = ''; }
        });

        backToLoginLink.addEventListener('click', (e) => {
            e.preventDefault();
            wrapper.classList.remove('animate-forgot');
        });

        // Password toggle functionality
        passwordToggle.addEventListener('click', (e) => {
            e.preventDefault();
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                passwordIcon.classList.remove('fa-eye');
                passwordIcon.classList.add('fa-eye-slash');
                passwordToggle.classList.add('active');
            } else {
                passwordInput.type = 'password';
                passwordIcon.classList.remove('fa-eye-slash');
                passwordIcon.classList.add('fa-eye');
                passwordToggle.classList.remove('active');
            }
        });

        let currentCaptchaCode = '';
        let currentForgotCaptchaCode = '';

        // Generate random CAPTCHA code
        function generateCaptchaCode() {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
            let result = '';
            for (let i = 0; i < 5; i++) {
                result += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            return result;
        }

        // Draw CAPTCHA on canvas (Login)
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
        // Draw CAPTCHA on canvas (Forgot)
        function drawForgotCaptcha() {
            const ctx = fCaptchaCanvas.getContext('2d');
            const width = fCaptchaCanvas.width;
            const height = fCaptchaCanvas.height;
            ctx.clearRect(0, 0, width, height);
            currentForgotCaptchaCode = generateCaptchaCode();
            fCaptchaAnswer.value = currentForgotCaptchaCode;
            fCaptchaText.textContent = currentForgotCaptchaCode;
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
            for (let i = 0; i < currentForgotCaptchaCode.length; i++) {
                const char = currentForgotCaptchaCode[i];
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

        // CAPTCHA refresh handlers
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
        if (fCaptchaRefresh) {
            fCaptchaRefresh.addEventListener('click', (e) => {
                e.preventDefault();
                drawForgotCaptcha();
                fCaptchaInput.value = '';
            });
        }
        if (fCaptchaCanvas) {
            fCaptchaCanvas.addEventListener('click', (e) => {
                e.preventDefault();
                drawForgotCaptcha();
                fCaptchaInput.value = '';
            });
        }

        // Initialize CAPTCHAs
        drawCaptcha();
        if (fCaptchaCanvas) { drawForgotCaptcha(); }
    </script>
</body>
</html>
