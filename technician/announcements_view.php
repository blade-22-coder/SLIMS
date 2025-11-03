<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/notifications.php';

requireLogin();
requireRole(['technician']);

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$user_department = $_SESSION['department'];

// Mark announcement as viewed if ID provided
if (isset($_GET['id'])) {
    $announcement_id = intval($_GET['id']);
    $source = isset($_GET['source']) ? $_GET['source'] : 'system';
    markAnnouncementAsViewed($conn, $announcement_id, $user_id, $source);
}

// Get active announcements
$announcements = getActiveAnnouncements($conn, $user_role, $user_department);

$page_title = 'Announcements';
require_once 'includes/header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-bullhorn text-primary"></i> System Announcements</h2>
        <p class="text-muted mb-0">View important announcements and updates</p>
    </div>
    <span class="badge bg-info" style="font-size: 1.2rem;">
        <?php echo count($announcements); ?> Active
    </span>
</div>

<!-- Announcements List -->
<div class="row">
    <?php if (empty($announcements)): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="fas fa-bullhorn fa-3x text-muted mb-3"></i>
                    <h5>No Active Announcements</h5>
                    <p class="text-muted">There are no announcements at this time</p>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($announcements as $ann): ?>
        <div class="col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-<?php echo $ann['priority'] == 'Urgent' ? 'danger' : ($ann['priority'] == 'Important' ? 'warning' : 'primary'); ?> text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">
                            <i class="fas fa-<?php echo $ann['priority'] == 'Urgent' ? 'exclamation-triangle' : ($ann['priority'] == 'Important' ? 'exclamation-circle' : 'info-circle'); ?>"></i>
                            <?php echo htmlspecialchars($ann['title']); ?>
                        </h6>
                        <span class="badge bg-light text-dark"><?php echo $ann['priority']; ?></span>
                    </div>
                </div>
                <div class="card-body">
                    <p class="card-text"><?php echo nl2br(htmlspecialchars($ann['message'])); ?></p>
                    
                    <div class="mt-3">
                        <small class="text-muted">
                            <i class="fas fa-user"></i> Posted by: <?php echo htmlspecialchars($ann['posted_by_name']); ?><br>
                            <i class="fas fa-calendar"></i> <?php echo date('M d, Y h:i A', strtotime($ann['created_at'])); ?>
                            <?php if ($ann['expires_at']): ?>
                                <br><i class="fas fa-clock"></i> Expires: <?php echo date('M d, Y', strtotime($ann['expires_at'])); ?>
                            <?php endif; ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php 
closeDBConnection($conn);
require_once 'includes/footer.php'; 
?>
