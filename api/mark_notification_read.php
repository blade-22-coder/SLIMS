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

$data = json_decode(file_get_contents('php://input'), true);
$notification_id = isset($data['notification_id']) ? intval($data['notification_id']) : 0;
$user_id = $_SESSION['user_id'];

if ($notification_id > 0) {
    $conn = getDBConnection();
    $success = markNotificationAsRead($conn, $notification_id, $user_id);
    closeDBConnection($conn);
    
    echo json_encode(['success' => $success]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid notification ID']);
}
?>
