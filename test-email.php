<?php
require_once 'config/email.php';

echo "<h2>Email System Test</h2>";

// Test email sending
$test_email = "test@example.com";
$test_name = "Test User";
$test_pin = "123456";

echo "<p>Testing 2FA email sending...</p>";

try {
    $result = EmailConfig::send2FAPIN($test_email, $test_name, $test_pin);
    
    if ($result) {
        echo "<div style='color: green; background: #d1fae5; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "✅ Email sent successfully!";
        echo "</div>";
        
        echo "<p><strong>Email Details:</strong></p>";
        echo "<ul>";
        echo "<li><strong>To:</strong> {$test_email}</li>";
        echo "<li><strong>Name:</strong> {$test_name}</li>";
        echo "<li><strong>PIN:</strong> {$test_pin}</li>";
        echo "<li><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</li>";
        echo "</ul>";
        
        echo "<p><strong>Check the following files:</strong></p>";
        echo "<ul>";
        echo "<li><code>logs/email_log.txt</code> - Main email log</li>";
        echo "<li><code>logs/email_*.txt</code> - Individual email data files</li>";
        echo "<li><code>logs/email_*.html</code> - HTML preview files</li>";
        echo "</ul>";
        
        // List recent email files
        if (is_dir('logs')) {
            $files = glob('logs/email_*.html');
            if (!empty($files)) {
                echo "<p><strong>Recent Email Files:</strong></p>";
                echo "<ul>";
                foreach (array_slice($files, -5) as $file) {
                    echo "<li><a href='{$file}' target='_blank'>" . basename($file) . "</a></li>";
                }
                echo "</ul>";
            }
        }
        
    } else {
        echo "<div style='color: red; background: #fee2e2; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "❌ Email sending failed!";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='color: red; background: #fee2e2; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
    echo "❌ Error: " . $e->getMessage();
    echo "</div>";
}

echo "<hr>";
echo "<p><a href='login.php'>← Back to Login</a></p>";
?>



