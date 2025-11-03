<?php
/**
 * Notification Checker - Run periodically to check for system alerts
 * Can be called via AJAX or cron job
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$conn = getDBConnection();

// Check for low stock items
$low_stock_result = $conn->query("SELECT * FROM inventory_items WHERE deleted_at IS NULL AND quantity <= minimum_quantity");
while ($item = $low_stock_result->fetch_assoc()) {
    // Check if notification already exists for this item (within last 24 hours)
    $check = $conn->query("SELECT COUNT(*) as count FROM notifications 
                           WHERE reference_id = {$item['item_id']} 
                           AND type = 'warning' 
                           AND title = 'Low Stock Alert' 
                           AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)");
    
    if ($check->fetch_assoc()['count'] == 0) {
        // Notify all admins and HODs
        $admin_result = $conn->query("SELECT user_id FROM users WHERE role IN ('admin', 'hod') AND status = 'active'");
        while ($admin = $admin_result->fetch_assoc()) {
            createNotification($conn, $admin['user_id'], 
                'Low Stock Alert', 
                "Item '{$item['item_name']}' ({$item['item_code']}) is low on stock. Current: {$item['quantity']}, Minimum: {$item['minimum_quantity']}", 
                'warning', $item['item_id']);
        }
    }
}

// Check for expiring items (within 30 days)
$expiring_result = $conn->query("SELECT * FROM inventory_items 
                                 WHERE deleted_at IS NULL 
                                 AND expiry_date IS NOT NULL 
                                 AND DATEDIFF(expiry_date, CURDATE()) <= 30 
                                 AND DATEDIFF(expiry_date, CURDATE()) >= 0");
while ($item = $expiring_result->fetch_assoc()) {
    $days_left = round((strtotime($item['expiry_date']) - time()) / (60 * 60 * 24));
    
    // Check if notification already exists for this item (within last 7 days)
    $check = $conn->query("SELECT COUNT(*) as count FROM notifications 
                           WHERE reference_id = {$item['item_id']} 
                           AND type = 'warning' 
                           AND title = 'Expiring Item Alert' 
                           AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)");
    
    if ($check->fetch_assoc()['count'] == 0) {
        // Notify all admins and HODs
        $admin_result = $conn->query("SELECT user_id FROM users WHERE role IN ('admin', 'hod') AND status = 'active'");
        while ($admin = $admin_result->fetch_assoc()) {
            createNotification($conn, $admin['user_id'], 
                'Expiring Item Alert', 
                "Item '{$item['item_name']}' will expire in $days_left days", 
                'warning', $item['item_id']);
        }
    }
}

// Check for expired items
$expired_result = $conn->query("SELECT * FROM inventory_items 
                                WHERE deleted_at IS NULL 
                                AND expiry_date IS NOT NULL 
                                AND expiry_date < CURDATE()");
while ($item = $expired_result->fetch_assoc()) {
    // Check if notification already exists for this item (within last 7 days)
    $check = $conn->query("SELECT COUNT(*) as count FROM notifications 
                           WHERE reference_id = {$item['item_id']} 
                           AND type = 'danger' 
                           AND title = 'Expired Item Alert' 
                           AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)");
    
    if ($check->fetch_assoc()['count'] == 0) {
        // Notify all admins and HODs
        $admin_result = $conn->query("SELECT user_id FROM users WHERE role IN ('admin', 'hod') AND status = 'active'");
        while ($admin = $admin_result->fetch_assoc()) {
            createNotification($conn, $admin['user_id'], 
                'Expired Item Alert', 
                "Item '{$item['item_name']}' ({$item['item_code']}) has expired!", 
                'danger', $item['item_id']);
        }
    }
}

// Check for pending requests (older than 3 days)
$old_pending = $conn->query("SELECT lr.*, u.full_name as requester_name 
                             FROM lab_requests lr 
                             JOIN users u ON lr.requester_id = u.user_id 
                             WHERE lr.status = 'Pending' 
                             AND DATEDIFF(CURDATE(), lr.created_at) >= 3");
while ($request = $old_pending->fetch_assoc()) {
    // Check if notification already exists
    $check = $conn->query("SELECT COUNT(*) as count FROM notifications 
                           WHERE reference_id = {$request['request_id']} 
                           AND title = 'Pending Request Reminder' 
                           AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)");
    
    if ($check->fetch_assoc()['count'] == 0) {
        // Notify admins
        $admin_result = $conn->query("SELECT user_id FROM users WHERE role = 'admin' AND status = 'active'");
        while ($admin = $admin_result->fetch_assoc()) {
            createNotification($conn, $admin['user_id'], 
                'Pending Request Reminder', 
                "Request {$request['request_code']} from {$request['requester_name']} has been pending for 3+ days", 
                'info', $request['request_id']);
        }
    }
}

closeDBConnection($conn);

// Return JSON response if called via AJAX
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success', 'message' => 'Notifications checked']);
}
?>
