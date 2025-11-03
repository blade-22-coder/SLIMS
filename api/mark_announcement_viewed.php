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
$announcement_id = isset($data['announcement_id']) ? intval($data['announcement_id']) : 0;
$source = isset($data['source']) ? $data['source'] : 'system';
$user_id = $_SESSION['user_id'];

if ($announcement_id > 0) {
    $conn = getDBConnection();
    $success = markAnnouncementAsViewed($conn, $announcement_id, $user_id, $source);
    closeDBConnection($conn);
    
    echo json_encode(['success' => $success]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid announcement ID']);
}
?>
