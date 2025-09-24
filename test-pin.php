<?php
require_once 'config/database.php';

echo "<h2>🔐 Simple PIN System Test</h2>";

// Generate a test PIN
$test_pin = str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);

echo "<div style='background: linear-gradient(135deg, #1e40af, #3b82f6); color: white; font-size: 3rem; font-weight: bold; padding: 2rem; border-radius: 16px; margin: 2rem 0; letter-spacing: 0.5rem; font-family: Courier New, monospace; text-align: center; box-shadow: 0 10px 30px rgba(30, 64, 175, 0.3);'>";
echo $test_pin;
echo "</div>";

echo "<h3>✨ Features:</h3>";
echo "<ul>";
echo "<li><strong>4-digit PIN</strong> - Just like GCash</li>";
echo "<li><strong>No email needed</strong> - PIN shows on screen</li>";
echo "<li><strong>10-minute expiration</strong> - Security timeout</li>";
echo "<li><strong>Beautiful display</strong> - Large, easy to read</li>";
echo "<li><strong>Auto-refresh</strong> - Generate new PIN anytime</li>";
echo "</ul>";

echo "<h3>🎯 How it works:</h3>";
echo "<ol>";
echo "<li>User enters username + password + CAPTCHA</li>";
echo "<li>System generates 4-digit PIN (like: {$test_pin})</li>";
echo "<li>PIN displays on screen in large, beautiful format</li>";
echo "<li>User enters the PIN to complete login</li>";
echo "<li>PIN expires in 10 minutes for security</li>";
echo "</ol>";

echo "<h3>🔗 Test the System:</h3>";
echo "<p>";
echo "<a href='login.php' style='background: #3b82f6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Test Login with PIN</a> ";
echo "<a href='simple-2fa.php' style='background: #10b981; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>View PIN Page</a>";
echo "</p>";

echo "<div style='background: #d1fae5; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
echo "<h3>✅ Benefits:</h3>";
echo "<ul>";
echo "<li>No Gmail setup required</li>";
echo "<li>Works offline</li>";
echo "<li>Simple and fast</li>";
echo "<li>Secure 4-digit codes</li>";
echo "<li>Beautiful user interface</li>";
echo "</ul>";
echo "</div>";
?>



