<?php
require_once 'includes/auth.php';

if (isLoggedIn()) {
    // Log logout activity
    logActivity('user_logout', "User {$_SESSION['username']} logged out");
    
    // Destroy session
    session_destroy();
}

header('Location: login.php');
exit();
?>
