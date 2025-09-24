<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gmail SMTP Setup Guide</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .step {
            background: #f0f9ff;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #3b82f6;
        }
        .warning {
            background: #fef3c7;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #f59e0b;
        }
        .success {
            background: #d1fae5;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #10b981;
        }
        .code {
            background: #1f2937;
            color: #f9fafb;
            padding: 15px;
            border-radius: 5px;
            font-family: 'Courier New', monospace;
            margin: 10px 0;
        }
        .btn {
            background: #3b82f6;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 10px 5px;
        }
        .btn:hover {
            background: #2563eb;
        }
        .btn-success {
            background: #10b981;
        }
        .btn-success:hover {
            background: #059669;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📧 Gmail SMTP Setup Guide</h1>
        <p>Follow these steps to enable real Gmail email sending for 2FA PIN codes.</p>
        
        <div class="step">
            <h2>Step 1: Enable 2-Factor Authentication on Gmail</h2>
            <ol>
                <li>Go to <a href="https://myaccount.google.com/security" target="_blank">Google Account Security</a></li>
                <li>Click on <strong>"2-Step Verification"</strong></li>
                <li>Follow the setup process to enable 2FA</li>
                <li>You'll need your phone number for verification</li>
            </ol>
        </div>
        
        <div class="step">
            <h2>Step 2: Generate App Password</h2>
            <ol>
                <li>Go to <a href="https://myaccount.google.com/apppasswords" target="_blank">App Passwords</a></li>
                <li>Select <strong>"Mail"</strong> as the app</li>
                <li>Select <strong>"Other"</strong> as the device</li>
                <li>Type <strong>"Hotel Financial System"</strong> as the name</li>
                <li>Click <strong>"Generate"</strong></li>
                <li><strong>Copy the 16-character password</strong> (it looks like: abcd efgh ijkl mnop)</li>
            </ol>
        </div>
        
        <div class="step">
            <h2>Step 3: Update Configuration</h2>
            <p>Open <code>config/real-gmail.php</code> and update these lines:</p>
            <div class="code">
// CHANGE THESE TO YOUR ACTUAL GMAIL CREDENTIALS<br>
$this->mailer->setUsername('your-gmail@gmail.com'); // Your Gmail address<br>
$this->mailer->setPassword('your-app-password'); // Your 16-character App Password<br>
$this->mailer->setFrom('your-gmail@gmail.com', 'Hotel Financial Management System');
            </div>
        </div>
        
        <div class="warning">
            <h3>⚠️ Important Security Notes:</h3>
            <ul>
                <li><strong>Never use your regular Gmail password</strong> - only use App Passwords</li>
                <li><strong>Keep your App Password secure</strong> - don't share it with anyone</li>
                <li><strong>App Passwords are safer</strong> than regular passwords for applications</li>
            </ul>
        </div>
        
        <div class="step">
            <h2>Step 4: Test Gmail Setup</h2>
            <p>After updating the configuration, test the Gmail setup:</p>
            <a href="test-real-gmail.php" class="btn btn-success">Test Gmail Email</a>
            <a href="login.php" class="btn">Test 2FA Login</a>
        </div>
        
        <div class="success">
            <h3>✅ What You'll Get:</h3>
            <ul>
                <li><strong>Real emails</strong> sent to actual Gmail addresses</li>
                <li><strong>2FA PIN codes</strong> delivered to your inbox</li>
                <li><strong>Professional email templates</strong> with your branding</li>
                <li><strong>Secure authentication</strong> using Gmail's servers</li>
            </ul>
        </div>
        
        <div class="step">
            <h2>Step 5: Update Admin Email</h2>
            <p>Make sure your admin account has a real Gmail address:</p>
            <a href="change-admin-email.php" class="btn">Change Admin Email</a>
        </div>
        
        <hr style="margin: 30px 0;">
        
        <h3>📋 Quick Checklist:</h3>
        <ul>
            <li>☐ Enabled 2-Factor Authentication on Gmail</li>
            <li>☐ Generated App Password (16 characters)</li>
            <li>☐ Updated config/real-gmail.php with your credentials</li>
            <li>☐ Set admin email to a real Gmail address</li>
            <li>☐ Tested email sending</li>
            <li>☐ Tested 2FA login flow</li>
        </ul>
        
        <p><a href="index.php">← Back to Dashboard</a></p>
    </div>
</body>
</html>



