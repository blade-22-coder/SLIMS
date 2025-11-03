<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../config/notifications.php';

requireLogin();
requireRole(['admin']);

$conn = getDBConnection();

// Handle announcement actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['create_announcement'])) {
        $title = sanitizeInput($_POST['title']);
        $message = sanitizeInput($_POST['message']);
        $priority = sanitizeInput($_POST['priority']);
        $target_roles = isset($_POST['target_roles']) ? implode(',', $_POST['target_roles']) : 'all';
        $target_departments = isset($_POST['target_departments']) ? implode(',', $_POST['target_departments']) : 'all';
        $expires_at = !empty($_POST['expires_at']) ? $_POST['expires_at'] : NULL;
        
        $stmt = $conn->prepare("INSERT INTO system_announcements 
                               (posted_by, title, message, priority, target_roles, target_departments, expires_at) 
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssss", $_SESSION['user_id'], $title, $message, $priority, $target_roles, $target_departments, $expires_at);
        
        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'Create System Announcement', "Created announcement: $title");
            $_SESSION['success'] = 'System announcement posted successfully!';
        }
        $stmt->close();
        
    } elseif (isset($_POST['deactivate'])) {
        $announcement_id = intval($_POST['announcement_id']);
        $stmt = $conn->prepare("UPDATE system_announcements SET is_active = 0 WHERE announcement_id = ?");
        $stmt->bind_param("i", $announcement_id);
        
        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'Deactivate Announcement', "Deactivated announcement ID: $announcement_id");
            $_SESSION['success'] = 'Announcement deactivated!';
        }
        $stmt->close();
        
    } elseif (isset($_POST['activate'])) {
        $announcement_id = intval($_POST['announcement_id']);
        $stmt = $conn->prepare("UPDATE system_announcements SET is_active = 1 WHERE announcement_id = ?");
        $stmt->bind_param("i", $announcement_id);
        
        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'Activate Announcement', "Activated announcement ID: $announcement_id");
            $_SESSION['success'] = 'Announcement activated!';
        }
        $stmt->close();
        
    } elseif (isset($_POST['delete'])) {
        $announcement_id = intval($_POST['announcement_id']);
        $stmt = $conn->prepare("DELETE FROM system_announcements WHERE announcement_id = ?");
        $stmt->bind_param("i", $announcement_id);
        
        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'Delete Announcement', "Deleted announcement ID: $announcement_id");
            $_SESSION['success'] = 'Announcement deleted!';
        }
        $stmt->close();
    }
    
    header('Location: system_announcements.php');
    exit();
}

// Fetch all announcements
$announcements = array();
$query = "SELECT a.*, u.full_name as posted_by_name 
          FROM system_announcements a
          JOIN users u ON a.posted_by = u.user_id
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

$page_title = 'System Announcements';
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
        <h2 class="mb-1"><i class="fas fa-bullhorn text-primary"></i> System Announcements</h2>
        <p class="text-muted mb-0">Post and manage system-wide announcements</p>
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
                    <p class="text-muted">Create your first system announcement</p>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newAnnouncementModal">
                        <i class="fas fa-plus"></i> Create Announcement
                    </button>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($announcements as $ann): 
            $expires_at = isset($ann['expires_at']) ? $ann['expires_at'] : '';
            $is_active = isset($ann['is_active']) ? (bool)$ann['is_active'] : false;
            $is_expired = $expires_at && strtotime($expires_at) < time();
            $is_active = $is_active && !$is_expired;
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
                            <i class="fas fa-users"></i> Target: 
                            <?php 
                            $roles = $ann['target_roles'] == 'all' ? 'All Users' : str_replace(',', ', ', ucwords($ann['target_roles']));
                            $depts = $ann['target_departments'] == 'all' ? 'All Departments' : str_replace(',', ', ', $ann['target_departments']);
                            echo $roles . ' | ' . $depts;
                            ?>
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
                    <h5 class="modal-title"><i class="fas fa-bullhorn"></i> New System Announcement</h5>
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
                            <label class="form-label">Expiry Date (Optional)</label>
                            <input type="date" class="form-control" name="expires_at" 
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Target Roles *</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="admin" name="target_roles[]" id="role_admin">
                            <label class="form-check-label" for="role_admin">Administrators</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="hod" name="target_roles[]" id="role_hod">
                            <label class="form-check-label" for="role_hod">HODs</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="technician" name="target_roles[]" id="role_tech">
                            <label class="form-check-label" for="role_tech">Technicians</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="lecturer" name="target_roles[]" id="role_lecturer">
                            <label class="form-check-label" for="role_lecturer">Lecturers</label>
                        </div>
                        <small class="text-muted">Leave unchecked to target all users</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Target Departments *</label>
                        <?php foreach ($DEPARTMENTS as $dept): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="<?php echo $dept; ?>" name="target_departments[]" id="dept_<?php echo $dept; ?>">
                            <label class="form-check-label" for="dept_<?php echo $dept; ?>"><?php echo $dept; ?></label>
                        </div>
                        <?php endforeach; ?>
                        <small class="text-muted">Leave unchecked to target all departments</small>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <strong>Note:</strong> This announcement will be visible to the selected roles and departments across the entire system.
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
