<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

requireLogin();
requireRole(['hod', 'admin']);

$conn = getDBConnection();
$hod_department = $_SESSION['department'];

// Handle announcement actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['create_announcement'])) {
        $title = sanitizeInput($_POST['title']);
        $message = sanitizeInput($_POST['message']);
        $priority = sanitizeInput($_POST['priority']);
        $target_audience = sanitizeInput($_POST['target_audience']);
        $expires_at = !empty($_POST['expires_at']) ? $_POST['expires_at'] : NULL;
        
        $stmt = $conn->prepare("INSERT INTO hod_announcements 
                               (department, posted_by, title, message, priority, target_audience, expires_at) 
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sisssss", $hod_department, $_SESSION['user_id'], $title, $message, $priority, $target_audience, $expires_at);
        
        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'Create Announcement', "Created announcement: $title");
            $_SESSION['success'] = 'Announcement posted successfully!';
        }
        $stmt->close();
        
    } elseif (isset($_POST['deactivate'])) {
        $announcement_id = intval($_POST['announcement_id']);
        $stmt = $conn->prepare("UPDATE hod_announcements SET is_active = 0 WHERE announcement_id = ? AND department = ?");
        $stmt->bind_param("is", $announcement_id, $hod_department);
        
        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'Deactivate Announcement', "Deactivated announcement ID: $announcement_id");
            $_SESSION['success'] = 'Announcement deactivated!';
        }
        $stmt->close();
        
    } elseif (isset($_POST['activate'])) {
        $announcement_id = intval($_POST['announcement_id']);
        $stmt = $conn->prepare("UPDATE hod_announcements SET is_active = 1 WHERE announcement_id = ? AND department = ?");
        $stmt->bind_param("is", $announcement_id, $hod_department);
        
        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'Activate Announcement', "Activated announcement ID: $announcement_id");
            $_SESSION['success'] = 'Announcement activated!';
        }
        $stmt->close();
        
    } elseif (isset($_POST['delete'])) {
        $announcement_id = intval($_POST['announcement_id']);
        $stmt = $conn->prepare("DELETE FROM hod_announcements WHERE announcement_id = ? AND department = ?");
        $stmt->bind_param("is", $announcement_id, $hod_department);
        
        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'Delete Announcement', "Deleted announcement ID: $announcement_id");
            $_SESSION['success'] = 'Announcement deleted!';
        }
        $stmt->close();
    }
    
    header('Location: announcements.php');
    exit();
}

// Fetch announcements
$announcements = array();
$query = "SELECT a.*, u.full_name as posted_by_name 
          FROM hod_announcements a
          JOIN users u ON a.posted_by = u.user_id
          WHERE a.department = '$hod_department'
          ORDER BY a.created_at DESC";
$result = $conn->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $announcements[] = $row;
    }
}

// Get statistics
$total_announcements = count($announcements);
$active_announcements = 0;
$expired_announcements = 0;

foreach ($announcements as $ann) {
    if (isset($ann['is_active']) && $ann['is_active']) {
        if (isset($ann['expires_at']) && $ann['expires_at'] && strtotime($ann['expires_at']) < time()) {
            $expired_announcements++;
        } else {
            $active_announcements++;
        }
    }
}

// Ensure variables are integers
$total_announcements = (int)$total_announcements;
$active_announcements = (int)$active_announcements;
$expired_announcements = (int)$expired_announcements;

$page_title = 'Announcements';
require_once 'includes/header.php';
?>

<!-- Display Messages -->
<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-bullhorn text-primary"></i> Department Announcements</h2>
        <p class="text-muted mb-0">Post and manage announcements for <?php echo htmlspecialchars($hod_department); ?> department</p>
    </div>
    <div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newAnnouncementModal">
            <i class="fas fa-plus"></i> New Announcement
        </button>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card" style="background: linear-gradient(135deg, #667eea, #764ba2);">
            <i class="fas fa-list stat-icon"></i>
            <div class="stat-value"><?php echo $total_announcements; ?></div>
            <div class="stat-label">Total Announcements</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
            <i class="fas fa-check-circle stat-icon"></i>
            <div class="stat-value"><?php echo $active_announcements; ?></div>
            <div class="stat-label">Active</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card" style="background: linear-gradient(135deg, #fa709a, #fee140);">
            <i class="fas fa-clock stat-icon"></i>
            <div class="stat-value"><?php echo $expired_announcements; ?></div>
            <div class="stat-label">Expired</div>
        </div>
    </div>
</div>

<!-- Announcements List -->
<div class="row">
    <?php if (empty($announcements)): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="fas fa-bullhorn fa-3x text-muted mb-3"></i>
                    <h5>No Announcements Yet</h5>
                    <p class="text-muted">Create your first announcement to communicate with your department</p>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newAnnouncementModal">
                        <i class="fas fa-plus"></i> Create Announcement
                    </button>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($announcements as $ann): 
            $is_expired = $ann['expires_at'] && strtotime($ann['expires_at']) < time();
            $is_active = $ann['is_active'] && !$is_expired;
        ?>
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
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($ann['posted_by_name']); ?><br>
                            <i class="fas fa-calendar"></i> <?php echo date('M d, Y h:i A', strtotime($ann['created_at'])); ?><br>
                            <i class="fas fa-users"></i> Target: <?php echo $ann['target_audience']; ?>
                            <?php if ($ann['expires_at']): ?>
                                <br><i class="fas fa-clock"></i> Expires: <?php echo date('M d, Y', strtotime($ann['expires_at'])); ?>
                            <?php endif; ?>
                        </small>
                    </div>
                    
                    <div class="mt-3">
                        <?php if ($is_active): ?>
                            <span class="badge bg-success"><i class="fas fa-check-circle"></i> Active</span>
                        <?php elseif ($is_expired): ?>
                            <span class="badge bg-warning"><i class="fas fa-clock"></i> Expired</span>
                        <?php else: ?>
                            <span class="badge bg-secondary"><i class="fas fa-times-circle"></i> Inactive</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-footer bg-white">
                    <div class="d-flex justify-content-between">
                        <?php if ($ann['is_active']): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="announcement_id" value="<?php echo $ann['announcement_id']; ?>">
                                <button type="submit" name="deactivate" class="btn btn-sm btn-warning" onclick="return confirm('Deactivate this announcement?')">
                                    <i class="fas fa-eye-slash"></i> Deactivate
                                </button>
                            </form>
                        <?php else: ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="announcement_id" value="<?php echo $ann['announcement_id']; ?>">
                                <button type="submit" name="activate" class="btn btn-sm btn-success">
                                    <i class="fas fa-eye"></i> Activate
                                </button>
                            </form>
                        <?php endif; ?>
                        
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="announcement_id" value="<?php echo $ann['announcement_id']; ?>">
                            <button type="submit" name="delete" class="btn btn-sm btn-danger" onclick="return confirm('Delete this announcement permanently?')">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- New Announcement Modal -->
<div class="modal fade" id="newAnnouncementModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-bullhorn"></i> New Announcement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Title *</label>
                        <input type="text" class="form-control" name="title" required 
                               placeholder="Enter announcement title">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Message *</label>
                        <textarea class="form-control" name="message" rows="5" required 
                                  placeholder="Enter announcement message..."></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Priority *</label>
                            <select class="form-select" name="priority" required>
                                <option value="Normal">Normal</option>
                                <option value="Important">Important</option>
                                <option value="Urgent">Urgent</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Target Audience *</label>
                            <select class="form-select" name="target_audience" required>
                                <option value="All">All Department Staff</option>
                                <option value="Technicians">Technicians Only</option>
                                <option value="Lecturers">Lecturers Only</option>
                                <option value="Staff">Support Staff Only</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Expiry Date (Optional)</label>
                        <input type="date" class="form-control" name="expires_at" 
                               min="<?php echo date('Y-m-d'); ?>">
                        <small class="text-muted">Leave empty for no expiry</small>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <strong>Note:</strong> This announcement will be visible to the selected audience in your department.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_announcement" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Post Announcement
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
closeDBConnection($conn);
require_once 'includes/footer.php'; 
?>
