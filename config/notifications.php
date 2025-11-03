<?php
// Notifications Helper Functions
// Date: October 10, 2025

/**
 * Create a notification for a user
 */
function createNotification($conn, $user_id, $title, $message, $type = 'info', $category = null, $link = null) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, category, link) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $user_id, $title, $message, $type, $category, $link);
    return $stmt->execute();
}

/**
 * Get unread notifications count for a user
 */
function getUnreadNotificationsCount($conn, $user_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['count'];
}

/**
 * Get recent notifications for a user
 */
function getRecentNotifications($conn, $user_id, $limit = 10) {
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param("ii", $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $notifications = array();
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
    return $notifications;
}

/**
 * Mark notification as read
 */
function markNotificationAsRead($conn, $notification_id, $user_id) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notification_id, $user_id);
    return $stmt->execute();
}

/**
 * Mark all notifications as read for a user
 */
function markAllNotificationsAsRead($conn, $user_id) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    return $stmt->execute();
}

/**
 * Get active announcements for a user based on role and department
 */
function getActiveAnnouncements($conn, $user_role, $user_department) {
    $announcements = array();
    
    // Get system-wide announcements
    $query1 = "SELECT sa.announcement_id, sa.posted_by, sa.title, sa.message, sa.priority, 
                      sa.is_active, sa.created_at, sa.expires_at, u.full_name as posted_by_name, 
                      'system' as source
               FROM system_announcements sa
               LEFT JOIN users u ON sa.posted_by = u.user_id
               WHERE sa.is_active = 1 
               AND (sa.expires_at IS NULL OR sa.expires_at > NOW())
               AND (sa.target_roles = 'all' OR FIND_IN_SET(?, sa.target_roles))
               AND (sa.target_departments = 'all' OR FIND_IN_SET(?, sa.target_departments))";
    
    $stmt1 = $conn->prepare($query1);
    if ($stmt1) {
        $stmt1->bind_param("ss", $user_role, $user_department);
        $stmt1->execute();
        $result1 = $stmt1->get_result();
        while ($row = $result1->fetch_assoc()) {
            $announcements[] = $row;
        }
        $stmt1->close();
    }
    
    // Get HOD announcements
    $query2 = "SELECT ha.announcement_id, ha.posted_by, ha.title, ha.message, ha.priority, 
                      ha.is_active, ha.created_at, ha.expires_at, u.full_name as posted_by_name,
                      'hod' as source
               FROM hod_announcements ha
               LEFT JOIN users u ON ha.posted_by = u.user_id
               WHERE ha.is_active = 1 
               AND (ha.expires_at IS NULL OR ha.expires_at > NOW())
               AND ha.department = ?
               AND (ha.target_audience = 'All' 
                    OR (ha.target_audience = 'Technicians' AND ? = 'technician')
                    OR (ha.target_audience = 'Lecturers' AND ? = 'lecturer')
                    OR (ha.target_audience = 'Staff' AND ? = 'staff'))";
    
    $stmt2 = $conn->prepare($query2);
    if ($stmt2) {
        $stmt2->bind_param("ssss", $user_department, $user_role, $user_role, $user_role);
        $stmt2->execute();
        $result2 = $stmt2->get_result();
        while ($row = $result2->fetch_assoc()) {
            $announcements[] = $row;
        }
        $stmt2->close();
    }
    
    // Sort by priority and date
    usort($announcements, function($a, $b) {
        $priority_order = array('Urgent' => 1, 'Important' => 2, 'Normal' => 3);
        $a_priority = isset($priority_order[$a['priority']]) ? $priority_order[$a['priority']] : 3;
        $b_priority = isset($priority_order[$b['priority']]) ? $priority_order[$b['priority']] : 3;
        
        if ($a_priority != $b_priority) {
            return $a_priority - $b_priority;
        }
        
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    return $announcements;
}

/**
 * Get unread announcements count for a user
 */
function getUnreadAnnouncementsCount($conn, $user_id, $user_role, $user_department) {
    // Check if source column exists in announcement_views table
    $check_column = $conn->query("SHOW COLUMNS FROM announcement_views LIKE 'source'");
    $has_source_column = $check_column->num_rows > 0;
    
    // Count system announcements
    if ($has_source_column) {
        $query = "SELECT COUNT(*) as count 
                  FROM system_announcements sa
                  WHERE sa.is_active = 1 
                  AND (sa.expires_at IS NULL OR sa.expires_at > NOW())
                  AND (sa.target_roles = 'all' OR FIND_IN_SET(?, sa.target_roles))
                  AND (sa.target_departments = 'all' OR FIND_IN_SET(?, sa.target_departments))
                  AND sa.announcement_id NOT IN (
                      SELECT announcement_id FROM announcement_views WHERE user_id = ? AND source = 'system'
                  )";
    } else {
        $query = "SELECT COUNT(*) as count 
                  FROM system_announcements sa
                  WHERE sa.is_active = 1 
                  AND (sa.expires_at IS NULL OR sa.expires_at > NOW())
                  AND (sa.target_roles = 'all' OR FIND_IN_SET(?, sa.target_roles))
                  AND (sa.target_departments = 'all' OR FIND_IN_SET(?, sa.target_departments))
                  AND sa.announcement_id NOT IN (
                      SELECT announcement_id FROM announcement_views WHERE user_id = ?
                  )";
    }
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        return 0; // Return 0 if query fails
    }
    $stmt->bind_param("ssi", $user_role, $user_department, $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $system_count = $result['count'];
    
    // Count HOD announcements
    if ($has_source_column) {
        $query2 = "SELECT COUNT(*) as count 
                   FROM hod_announcements ha
                   WHERE ha.is_active = 1 
                   AND (ha.expires_at IS NULL OR ha.expires_at > NOW())
                   AND ha.department = ?
                   AND (ha.target_audience = 'All' 
                        OR (ha.target_audience = 'Technicians' AND ? = 'technician')
                        OR (ha.target_audience = 'Lecturers' AND ? = 'lecturer')
                        OR (ha.target_audience = 'Staff' AND ? = 'staff'))
                   AND ha.announcement_id NOT IN (
                       SELECT announcement_id FROM announcement_views WHERE user_id = ? AND source = 'hod'
                   )";
    } else {
        // Without source column, we can't properly track HOD announcements separately
        // So we just count all unviewed HOD announcements
        $query2 = "SELECT COUNT(*) as count 
                   FROM hod_announcements ha
                   WHERE ha.is_active = 1 
                   AND (ha.expires_at IS NULL OR ha.expires_at > NOW())
                   AND ha.department = ?
                   AND (ha.target_audience = 'All' 
                        OR (ha.target_audience = 'Technicians' AND ? = 'technician')
                        OR (ha.target_audience = 'Lecturers' AND ? = 'lecturer')
                        OR (ha.target_audience = 'Staff' AND ? = 'staff'))";
    }
    
    $stmt2 = $conn->prepare($query2);
    if (!$stmt2) {
        return $system_count; // Return system count if HOD query fails
    }
    
    if ($has_source_column) {
        $stmt2->bind_param("ssssi", $user_department, $user_role, $user_role, $user_role, $user_id);
    } else {
        $stmt2->bind_param("ssss", $user_department, $user_role, $user_role, $user_role);
    }
    
    $stmt2->execute();
    $result2 = $stmt2->get_result()->fetch_assoc();
    $hod_count = $result2['count'];
    
    return $system_count + $hod_count;
}

/**
 * Mark announcement as viewed by user
 */
function markAnnouncementAsViewed($conn, $announcement_id, $user_id, $source = 'system') {
    // Check if source column exists
    $check_column = $conn->query("SHOW COLUMNS FROM announcement_views LIKE 'source'");
    $has_source_column = $check_column->num_rows > 0;
    
    if ($has_source_column) {
        $stmt = $conn->prepare("INSERT IGNORE INTO announcement_views (announcement_id, user_id, source) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $announcement_id, $user_id, $source);
    } else {
        $stmt = $conn->prepare("INSERT IGNORE INTO announcement_views (announcement_id, user_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $announcement_id, $user_id);
    }
    
    return $stmt->execute();
}

/**
 * Create notification for request approval
 */
function notifyRequestApproval($conn, $requester_id, $request_code, $status) {
    $title = "Request $status";
    $message = "Your lab request $request_code has been $status.";
    $type = $status == 'Approved' ? 'success' : 'danger';
    $link = "lecturer/my_requests.php";
    
    return createNotification($conn, $requester_id, $title, $message, $type, 'request', $link);
}

/**
 * Create notification for low stock items
 */
function notifyLowStock($conn, $technician_id, $item_name) {
    $title = "Low Stock Alert";
    $message = "Item '$item_name' is running low on stock. Please reorder.";
    $type = 'warning';
    $link = "technician/inventory.php?filter=low_stock";
    
    return createNotification($conn, $technician_id, $title, $message, $type, 'inventory', $link);
}

/**
 * Create notification for overdue returns
 */
function notifyOverdueReturn($conn, $user_id, $item_name, $days_overdue) {
    $title = "Overdue Return";
    $message = "Item '$item_name' is $days_overdue days overdue. Please return it immediately.";
    $type = 'danger';
    $link = "lecturer/my_requests.php";
    
    return createNotification($conn, $user_id, $title, $message, $type, 'return', $link);
}

/**
 * Create notification for maintenance due
 */
function notifyMaintenanceDue($conn, $technician_id, $item_name, $due_date) {
    $title = "Maintenance Due";
    $message = "Maintenance for '$item_name' is due on $due_date.";
    $type = 'warning';
    $link = "technician/maintenance.php";
    
    return createNotification($conn, $technician_id, $title, $message, $type, 'maintenance', $link);
}

/**
 * Create notification for new request (for technician/HOD)
 */
function notifyNewRequest($conn, $recipient_id, $request_code, $requester_name) {
    $title = "New Lab Request";
    $message = "New request $request_code from $requester_name requires your approval.";
    $type = 'info';
    $link = "requests.php";
    
    return createNotification($conn, $recipient_id, $title, $message, $type, 'request', $link);
}

/**
 * Broadcast notification to all users with specific role
 */
function broadcastNotificationToRole($conn, $role, $title, $message, $type = 'info', $category = null, $link = null) {
    $users = $conn->query("SELECT user_id FROM users WHERE role = '$role' AND deleted_at IS NULL");
    $count = 0;
    
    while ($user = $users->fetch_assoc()) {
        if (createNotification($conn, $user['user_id'], $title, $message, $type, $category, $link)) {
            $count++;
        }
    }
    
    return $count;
}

/**
 * Broadcast notification to all users in a department
 */
function broadcastNotificationToDepartment($conn, $department, $title, $message, $type = 'info', $category = null, $link = null) {
    $users = $conn->query("SELECT user_id FROM users WHERE department = '$department' AND deleted_at IS NULL");
    $count = 0;
    
    while ($user = $users->fetch_assoc()) {
        if (createNotification($conn, $user['user_id'], $title, $message, $type, $category, $link)) {
            $count++;
        }
    }
    
    return $count;
}
?>
