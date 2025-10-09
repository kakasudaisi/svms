<?php
require_once 'includes/functions.php';

// Log logout activity
if (isLoggedIn()) {
    logActivity('USER_LOGOUT', 'User logged out');
}

// Destroy session
session_destroy();

// Redirect to login
header('Location: login.php');
exit();
?>
