<?php
session_start();
require_once 'config/database.php';

// Helper function
function logActivity($conn, $user_id, $action, $description = '') {
    $ip_address = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $action, $description, $ip_address);
    $stmt->execute();
    $stmt->close();
}

// Log logout activity before destroying session
if (isset($_SESSION['user_id'])) {
    $conn = getDBConnection();
    logActivity($conn, $_SESSION['user_id'], 'Logout', 'User logged out successfully');
    closeDBConnection($conn);
}

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Destroy the session
session_destroy();

// Redirect to login page
header('Location: login.php');
exit();
?>
