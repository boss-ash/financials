<?php
require_once 'config/real-gmail.php';

echo "<h2>📧 Real Gmail SMTP Test</h2>";

// Test email sending with real Gmail
$test_email = "admin@gmail.com"; // Change this to your test email
$test_name = "Test User";
$test_pin = "123456";

echo "<p>Testing real Gmail email sending...</p>";

try {
    $gmail = new RealGmailSMTP();
    $result = $gmail->send2FAPIN($test_email, $test_name, $test_pin);
    
    if ($result) {
        echo "<div style='color: green; background: #d1fae5; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
        echo "✅ Gmail email sent successfully!";
        echo "</div>";
        
        echo "<h3>📧 Email Details:</h3>";
        echo "<ul>";
        echo "<li><strong>To:</strong> {$test_email}</li>";
        echo "<li><strong>Name:</strong> {$test_name}</li>";
        echo "<li><strong>PIN:</strong> {$test_pin}</li>";
        echo "<li><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</li>";
        echo "<li><strong>SMTP:</strong> smtp.gmail.com:587</li>";
        echo "</ul>";
        
        echo "<h3>📁 Check These Files:</h3>";
        echo "<ul>";
        echo "<li><code>logs/gmail_log.txt</code> - Gmail email log</li>";
        echo "<li><code>logs/gmail_email_*.txt</code> - Email data files</li>";
        echo "<li><code>logs/gmail_email_*.html</code> - HTML preview files</li>";
        echo "</ul>";
        
        // List recent Gmail files
        if (is_dir('logs')) {
            $files = glob('logs/gmail_email_*.html');
            if (!empty($files)) {
                echo "<h3>📄 Recent Gmail Email Files:</h3>";
                echo "<ul>";
                foreach (array_slice($files, -5) as $file) {
                    echo "<li><a href='{$file}' target='_blank'>" . basename($file) . "</a></li>";
                }
                echo "</ul>";
            }
        }
        
        echo "<div style='background: #e0f2fe; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
        echo "<h3>🎯 Next Steps:</h3>";
        echo "<ol>";
        echo "<li>Check your Gmail inbox for the test email</li>";
        echo "<li>If you don't see it, check your Spam folder</li>";
        echo "<li>Update the admin email to a real Gmail address</li>";
        echo "<li>Test the full 2FA login process</li>";
        echo "</ol>";
        echo "</div>";
        
    } else {
        echo "<div style='color: red; background: #fee2e2; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
        echo "❌ Gmail email sending failed!";
        echo "</div>";
        
        echo "<div style='background: #fef3c7; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
        echo "<h3>🔧 Troubleshooting:</h3>";
        echo "<ol>";
        echo "<li>Make sure you've updated <code>config/real-gmail.php</code> with your Gmail credentials</li>";
        echo "<li>Verify you're using an App Password, not your regular Gmail password</li>";
        echo "<li>Check that 2-Factor Authentication is enabled on your Gmail account</li>";
        echo "<li>Ensure your Gmail address is correct</li>";
        echo "</ol>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='color: red; background: #fee2e2; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
    echo "❌ Error: " . $e->getMessage();
    echo "</div>";
}

echo "<hr style='margin: 30px 0;'>";
echo "<h3>🔗 Quick Links:</h3>";
echo "<p>";
echo "<a href='gmail-setup-guide.php' class='btn' style='background: #3b82f6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Gmail Setup Guide</a> ";
echo "<a href='change-admin-email.php' class='btn' style='background: #10b981; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Change Admin Email</a> ";
echo "<a href='login.php' class='btn' style='background: #6b7280; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Test 2FA Login</a>";
echo "</p>";
?>



