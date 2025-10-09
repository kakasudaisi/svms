<?php
require_once 'includes/functions.php';

// Redirect to appropriate dashboard based on login status
if (isLoggedIn()) {
    if ($_SESSION['user_role'] === 'ADMIN') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: student/dashboard.php');
    }
    exit();
} else {
    header('Location: login.php');
    exit();
}
?>
