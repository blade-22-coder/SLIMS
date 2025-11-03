<?php
// Entry point for SLIMS - Redirect to homepage
session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['username'])) {
    // User is logged in, redirect to role-specific dashboard
    $role = $_SESSION['role'];
    switch($role) {
        case 'admin':
            header('Location: admin/dashboard.php');
            break;
        case 'hod':
            header('Location: hod/dashboard.php');
            break;
        case 'technician':
            header('Location: technician/dashboard.php');
            break;
        case 'lecturer':
            header('Location: lecturer/dashboard.php');
            break;
        default:
            header('Location: login.php');
    }
    exit();
}

// Not logged in, show homepage
header('Location: home.php');
exit();
?>
