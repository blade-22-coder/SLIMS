<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/notifications.php';

requireLogin();
requireRole(['technician']);

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Handle actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['mark_all_read'])) {
        markAllNotificationsAsRead($conn, $user_id);
        $_SESSION['success'] = 'All notifications marked as read!';
        header('Location: notifications.php');
        exit();
    } elseif (isset($_POST['delete_notification'])) {
        $notif_id = intval($_POST['notification_id']);
        $stmt = $conn->prepare("DELETE FROM notifications WHERE notification_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $notif_id, $user_id);
        $stmt->execute();
        $_SESSION['success'] = 'Notification deleted!';
        header('Location: notifications.php');
        exit();
    }
}

// Mark single notification as read
if (isset($_GET['mark_read'])) {
    $notif_id = intval($_GET['mark_read']);
    markNotificationAsRead($conn, $notif_id, $user_id);
    header('Location: notifications.php');
    exit();
}

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$filter_sql = '';
if ($filter == 'unread') {
    $filter_sql = " AND is_read = 0";
} elseif ($filter == 'read') {
    $filter_sql = " AND is_read = 1";
}

// Fetch notifications
$notifications = array();
$query = "SELECT * FROM notifications WHERE user_id = $user_id $filter_sql ORDER BY created_at DESC";
$result = $conn->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
}

// Get counts
$unread_count = getUnreadNotificationsCount($conn, $user_id);
$total_count = count($notifications);

$page_title = 'Notifications';
require_once 'includes/header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-bell text-primary"></i> Notifications</h2>
        <p class="text-muted mb-0">View and manage your notifications</p>
    </div>
    <span class="badge bg-primary" style="font-size: 1.2rem;">
        <?php echo $unread_count; ?> Unread
    </span>
</div>

<!-- Display Messages -->
<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Filter Buttons -->
<div class="mb-4">
    <div class="btn-group" role="group">
        <a href="notifications.php?filter=all" class="btn btn-<?php echo $filter == 'all' ? 'primary' : 'outline-primary'; ?>">
            All (<?php echo $total_count; ?>)
        </a>
        <a href="notifications.php?filter=unread" class="btn btn-<?php echo $filter == 'unread' ? 'primary' : 'outline-primary'; ?>">
            Unread (<?php echo $unread_count; ?>)
        </a>
        <a href="notifications.php?filter=read" class="btn btn-<?php echo $filter == 'read' ? 'primary' : 'outline-primary'; ?>">
            Read
        </a>
    </div>
    
    <?php if ($unread_count > 0): ?>
        <form method="POST" style="display: inline;" class="ms-2">
            <button type="submit" name="mark_all_read" class="btn btn-success">
                <i class="fas fa-check-double"></i> Mark All as Read
            </button>
        </form>
    <?php endif; ?>
</div>

<!-- Notifications List -->
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if (empty($notifications)): ?>
        <div class="text-center py-5">
            <i class="fas fa-bell-slash fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No notifications</h5>
            <p class="text-muted">You'll see notifications here when there's activity</p>
        </div>
        <?php else: ?>
        <div class="list-group list-group-flush">
            <?php foreach ($notifications as $notif): ?>
            <div class="list-group-item <?php echo !$notif['is_read'] ? 'bg-light border-start border-primary border-4' : ''; ?>">
                <div class="d-flex">
                    <div class="flex-shrink-0 me-3">
                        <i class="fas fa-<?php 
                            echo $notif['type'] == 'success' ? 'check-circle text-success' : 
                                ($notif['type'] == 'warning' ? 'exclamation-triangle text-warning' : 
                                ($notif['type'] == 'danger' ? 'times-circle text-danger' : 'info-circle text-info')); 
                        ?> fa-2x"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="mb-1">
                                    <?php echo htmlspecialchars($notif['title']); ?>
                                    <?php if (!$notif['is_read']): ?>
                                        <span class="badge bg-primary ms-2">New</span>
                                    <?php endif; ?>
                                </h6>
                                <p class="mb-2"><?php echo htmlspecialchars($notif['message']); ?></p>
                                <small class="text-muted">
                                    <i class="fas fa-clock"></i> <?php echo date('M d, Y h:i A', strtotime($notif['created_at'])); ?>
                                    <?php if ($notif['category']): ?>
                                        | <span class="badge bg-secondary"><?php echo htmlspecialchars($notif['category']); ?></span>
                                    <?php endif; ?>
                                </small>
                            </div>
                            <div class="btn-group">
                                <?php if (!$notif['is_read']): ?>
                                    <a href="notifications.php?mark_read=<?php echo $notif['notification_id']; ?>" 
                                       class="btn btn-sm btn-success" title="Mark as read">
                                        <i class="fas fa-check"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if ($notif['link']): ?>
                                    <a href="<?php echo $notif['link']; ?>" class="btn btn-sm btn-primary" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                <?php endif; ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="notification_id" value="<?php echo $notif['notification_id']; ?>">
                                    <button type="submit" name="delete_notification" class="btn btn-sm btn-danger" 
                                            onclick="return confirm('Delete this notification?')" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php 
closeDBConnection($conn);
require_once 'includes/footer.php'; 
?>
