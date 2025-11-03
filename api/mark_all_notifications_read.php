<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/notifications.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();
$success = markAllNotificationsAsRead($conn, $user_id);
closeDBConnection($conn);

echo json_encode(['success' => $success]);
?>
