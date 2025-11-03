<?php
// Notifications Dropdown Component
// Include this in header files to show notifications

if (!isset($conn)) {
    $conn = getDBConnection();
}

require_once __DIR__ . '/../config/notifications.php';

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$user_department = isset($_SESSION['department']) ? $_SESSION['department'] : '';

// Get unread counts
$unread_notifications = getUnreadNotificationsCount($conn, $user_id);
$unread_announcements = getUnreadAnnouncementsCount($conn, $user_id, $user_role, $user_department);
$total_unread = $unread_notifications + $unread_announcements;

// Get recent notifications
$recent_notifications = getRecentNotifications($conn, $user_id, 5);

// Get active announcements
$active_announcements = getActiveAnnouncements($conn, $user_role, $user_department);
?>

<!-- Notifications Dropdown -->
<div class="dropdown">
    <button class="btn btn-link position-relative" type="button" id="notificationsDropdown" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fas fa-bell fa-lg"></i>
        <?php if ($total_unread > 0): ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                <?php echo $total_unread > 99 ? '99+' : $total_unread; ?>
            </span>
        <?php endif; ?>
    </button>
    
    <div class="dropdown-menu dropdown-menu-end notifications-dropdown" aria-labelledby="notificationsDropdown" style="width: 350px; max-height: 500px; overflow-y: auto;">
        <div class="dropdown-header d-flex justify-content-between align-items-center">
            <span><strong>Notifications</strong></span>
            <?php if ($unread_notifications > 0): ?>
                <a href="javascript:void(0)" onclick="markAllAsRead()" class="small text-primary">Mark all read</a>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($active_announcements)): ?>
            <div class="dropdown-divider"></div>
            <h6 class="dropdown-header text-primary"><i class="fas fa-bullhorn"></i> Announcements</h6>
            <?php foreach (array_slice($active_announcements, 0, 3) as $announcement): ?>
                <a href="javascript:void(0)" onclick="viewAnnouncement(<?php echo $announcement['announcement_id']; ?>)" 
                   class="dropdown-item <?php echo $announcement['priority'] == 'Urgent' ? 'bg-danger-subtle' : ($announcement['priority'] == 'Important' ? 'bg-warning-subtle' : ''); ?>">
                    <div class="d-flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-<?php echo $announcement['priority'] == 'Urgent' ? 'exclamation-triangle text-danger' : ($announcement['priority'] == 'Important' ? 'exclamation-circle text-warning' : 'info-circle text-info'); ?>"></i>
                        </div>
                        <div class="flex-grow-1 ms-2">
                            <strong class="small"><?php echo htmlspecialchars($announcement['title']); ?></strong>
                            <p class="small mb-0 text-muted"><?php echo htmlspecialchars(substr($announcement['message'], 0, 80)); ?>...</p>
                            <small class="text-muted"><?php echo timeAgo($announcement['created_at']); ?></small>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
            <?php if (count($active_announcements) > 3): ?>
                <a href="announcements_view.php" class="dropdown-item text-center small text-primary">
                    View all announcements (<?php echo count($active_announcements); ?>)
                </a>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if (!empty($recent_notifications)): ?>
            <div class="dropdown-divider"></div>
            <h6 class="dropdown-header"><i class="fas fa-bell"></i> Recent Notifications</h6>
            <?php foreach ($recent_notifications as $notification): ?>
                <a href="<?php echo $notification['link'] ? $notification['link'] : 'javascript:void(0)'; ?>" 
                   onclick="markAsRead(<?php echo $notification['notification_id']; ?>)"
                   class="dropdown-item <?php echo !$notification['is_read'] ? 'bg-light' : ''; ?>">
                    <div class="d-flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-<?php 
                                echo $notification['type'] == 'success' ? 'check-circle text-success' : 
                                    ($notification['type'] == 'warning' ? 'exclamation-triangle text-warning' : 
                                    ($notification['type'] == 'danger' ? 'times-circle text-danger' : 'info-circle text-info')); 
                            ?>"></i>
                        </div>
                        <div class="flex-grow-1 ms-2">
                            <strong class="small"><?php echo htmlspecialchars($notification['title']); ?></strong>
                            <p class="small mb-0"><?php echo htmlspecialchars($notification['message']); ?></p>
                            <small class="text-muted"><?php echo timeAgo($notification['created_at']); ?></small>
                        </div>
                        <?php if (!$notification['is_read']): ?>
                            <div class="flex-shrink-0">
                                <span class="badge bg-primary rounded-pill">New</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <?php if (empty($recent_notifications) && empty($active_announcements)): ?>
            <div class="dropdown-item text-center text-muted py-4">
                <i class="fas fa-bell-slash fa-2x mb-2"></i>
                <p class="mb-0">No notifications</p>
            </div>
        <?php endif; ?>
        
        <div class="dropdown-divider"></div>
        <a href="notifications.php" class="dropdown-item text-center small text-primary">
            <i class="fas fa-eye"></i> View all notifications
        </a>
    </div>
</div>

<style>
.notifications-dropdown {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}
.notifications-dropdown .dropdown-item {
    white-space: normal;
    padding: 0.75rem 1rem;
    border-bottom: 1px solid #f0f0f0;
}
.notifications-dropdown .dropdown-item:hover {
    background-color: #f8f9fa;
}
.bg-danger-subtle {
    background-color: #f8d7da !important;
}
.bg-warning-subtle {
    background-color: #fff3cd !important;
}
</style>

<script>
function markAsRead(notificationId) {
    fetch('<?php echo BASE_URL; ?>api/mark_notification_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ notification_id: notificationId })
    });
}

function markAllAsRead() {
    fetch('<?php echo BASE_URL; ?>api/mark_all_notifications_read.php', {
        method: 'POST'
    }).then(() => {
        location.reload();
    });
}

function viewAnnouncement(announcementId) {
    fetch('<?php echo BASE_URL; ?>api/mark_announcement_viewed.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ announcement_id: announcementId })
    });
    window.location.href = 'announcements_view.php?id=' + announcementId;
}

// Helper function for time ago
<?php
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $time);
    }
}
?>
</script>

<?php
// Helper function to format time ago (PHP version for server-side)
if (!function_exists('timeAgo')) {
    function timeAgo($datetime) {
        $time = strtotime($datetime);
        $diff = time() - $time;
        
        if ($diff < 60) {
            return 'Just now';
        } elseif ($diff < 3600) {
            $mins = floor($diff / 60);
            return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
        } else {
            return date('M d, Y', $time);
        }
    }
}
?>
