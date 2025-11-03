<?php
$page_title = 'Activity Logs';
require_once 'includes/header.php';

$conn = getDBConnection();

// Handle clear old logs
if (isset($_GET['action']) && $_GET['action'] == 'clear_old') {
    $ninety_days_ago = date('Y-m-d', strtotime('-90 days'));
    $stmt = $conn->prepare("DELETE FROM activity_logs WHERE created_at < ?");
    $stmt->bind_param("s", $ninety_days_ago);
    
    if ($stmt->execute()) {
        $deleted = $stmt->affected_rows;
        logActivity($conn, $_SESSION['user_id'], 'Clear Old Logs', "Deleted $deleted logs older than 90 days");
        $_SESSION['success'] = "Successfully deleted $deleted old log entries.";
    } else {
        $_SESSION['error'] = 'Failed to clear old logs.';
    }
    $stmt->close();
    header('Location: activity-logs.php');
    exit();
}

// Fetch all activity logs
$logs = array();
$query = "SELECT al.*, u.full_name, u.role, u.department 
          FROM activity_logs al 
          JOIN users u ON al.user_id = u.user_id 
          ORDER BY al.created_at DESC";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $logs[] = $row;
}

// Get statistics
$total_logs = count($logs);
$today_logs = 0;
$unique_users = array();
foreach ($logs as $log) {
    if (date('Y-m-d', strtotime($log['created_at'])) == date('Y-m-d')) {
        $today_logs++;
    }
    $unique_users[$log['user_id']] = true;
}
$active_users = count($unique_users);
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-history text-primary"></i> Activity Logs</h2>
        <p class="text-muted mb-0">Monitor all system activities and user actions</p>
    </div>
    <button class="btn btn-danger" onclick="if(confirm('Are you sure you want to clear old logs?')) clearOldLogs()">
        <i class="fas fa-trash"></i> Clear Old Logs
    </button>
</div>

<!-- Alert Messages -->
<?php if (isset($_SESSION['success'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white;">
                <i class="fas fa-list"></i>
            </div>
            <div class="stat-value"><?php echo $total_logs; ?></div>
            <div class="stat-label">Total Activities</div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe); color: white;">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div class="stat-value"><?php echo $today_logs; ?></div>
            <div class="stat-label">Today's Activities</div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #fa709a, #fee140); color: white;">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-value"><?php echo $active_users; ?></div>
            <div class="stat-label">Active Users</div>
        </div>
    </div>
</div>

<!-- Activity Logs Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Date/Time</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Department</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?php echo $log['log_id']; ?></td>
                        <td><?php echo formatDateTime($log['created_at']); ?></td>
                        <td><strong><?php echo htmlspecialchars($log['full_name']); ?></strong></td>
                        <td>
                            <span class="badge bg-info">
                                <?php echo ucfirst($log['role']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($log['department']); ?></td>
                        <td>
                            <?php
                            $action_icon = 'fa-circle';
                            if (strpos($log['action'], 'Login') !== false) $action_icon = 'fa-sign-in-alt text-success';
                            elseif (strpos($log['action'], 'Logout') !== false) $action_icon = 'fa-sign-out-alt text-danger';
                            elseif (strpos($log['action'], 'Add') !== false) $action_icon = 'fa-plus text-primary';
                            elseif (strpos($log['action'], 'Delete') !== false) $action_icon = 'fa-trash text-danger';
                            elseif (strpos($log['action'], 'Update') !== false) $action_icon = 'fa-edit text-warning';
                            ?>
                            <i class="fas <?php echo $action_icon; ?>"></i>
                            <strong><?php echo htmlspecialchars($log['action']); ?></strong>
                        </td>
                        <td><?php echo htmlspecialchars($log['description']); ?></td>
                        <td><small class="text-muted"><?php echo htmlspecialchars($log['ip_address']); ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function clearOldLogs() {
    if (confirm('This will permanently delete logs older than 90 days. Continue?')) {
        window.location.href = 'activity-logs.php?action=clear_old';
    }
}
</script>

<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>
