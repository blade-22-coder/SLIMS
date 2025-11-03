<?php
$page_title = 'Staff Activity';
require_once 'includes/header.php';

$conn = getDBConnection();
$hod_department = $_SESSION['department'];

// Get date range filter
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-d', strtotime('-30 days'));
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');

// Get staff members (technicians in department)
$staff = array();
$staff_query = "SELECT user_id, full_name, email, created_at 
                FROM users 
                WHERE role = 'technician' 
                AND department = '$hod_department'
                AND deleted_at IS NULL
                ORDER BY full_name";
$staff_result = $conn->query($staff_query);
while ($row = $staff_result->fetch_assoc()) {
    $staff[] = $row;
}

// Get activity statistics for each staff member
$staff_stats = array();
foreach ($staff as $member) {
    $user_id = $member['user_id'];
    
    // Get activity counts
    $activities_result = $conn->query("SELECT COUNT(*) as count FROM activity_logs 
                                       WHERE user_id = $user_id 
                                       AND DATE(timestamp) BETWEEN '$date_from' AND '$date_to'");
    $activities = $activities_result ? $activities_result->fetch_assoc()['count'] : 0;
    
    // Get requests processed
    $requests_result = $conn->query("SELECT COUNT(*) as count FROM lab_requests 
                                     WHERE approved_by_technician = $user_id 
                                     AND DATE(technician_approval_date) BETWEEN '$date_from' AND '$date_to'");
    $requests_approved = $requests_result ? $requests_result->fetch_assoc()['count'] : 0;
    
    // Get items added
    $items_result = $conn->query("SELECT COUNT(*) as count FROM inventory_items 
                                  WHERE created_by = $user_id 
                                  AND department = '$hod_department'
                                  AND DATE(created_at) BETWEEN '$date_from' AND '$date_to'");
    $items_added = $items_result ? $items_result->fetch_assoc()['count'] : 0;
    
    // Get returns processed (items returned in department)
    $returns_result = $conn->query("SELECT COUNT(*) as count FROM request_items ri
                                    JOIN lab_requests lr ON ri.request_id = lr.request_id
                                    WHERE lr.department = '$hod_department'
                                    AND ri.is_returned = 1
                                    AND DATE(ri.actual_return_date) BETWEEN '$date_from' AND '$date_to'");
    $returns_processed = $returns_result ? $returns_result->fetch_assoc()['count'] : 0;
    
    // Get maintenance records
    $maintenance_result = $conn->query("SELECT COUNT(*) as count FROM maintenance_records mr
                                       JOIN inventory_items ii ON mr.item_id = ii.item_id
                                       WHERE mr.performed_by = $user_id 
                                       AND ii.department = '$hod_department'
                                       AND DATE(mr.maintenance_date) BETWEEN '$date_from' AND '$date_to'");
    $maintenance_done = $maintenance_result ? $maintenance_result->fetch_assoc()['count'] : 0;
    
    $staff_stats[$user_id] = array(
        'activities' => $activities,
        'requests_approved' => $requests_approved,
        'items_added' => $items_added,
        'returns_processed' => $returns_processed,
        'maintenance_done' => $maintenance_done
    );
}

// Get recent activities
$recent_activities = array();
$activities_query = "SELECT al.*, u.full_name 
                    FROM activity_logs al
                    JOIN users u ON al.user_id = u.user_id
                    WHERE u.department = '$hod_department' 
                    AND u.role = 'technician'
                    AND DATE(al.timestamp) BETWEEN '$date_from' AND '$date_to'
                    ORDER BY al.timestamp DESC
                    LIMIT 50";
$activities_result = $conn->query($activities_query);
if ($activities_result) {
    while ($row = $activities_result->fetch_assoc()) {
        $recent_activities[] = $row;
    }
}

// Calculate totals
$total_activities = 0;
$total_requests = 0;
$total_items = 0;
$total_returns = 0;
$total_maintenance = 0;

foreach ($staff_stats as $stats) {
    $total_activities += $stats['activities'];
    $total_requests += $stats['requests_approved'];
    $total_items += $stats['items_added'];
    $total_returns += $stats['returns_processed'];
    $total_maintenance += $stats['maintenance_done'];
}
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-users text-primary"></i> Staff Activity Monitoring</h2>
        <p class="text-muted mb-0">Monitor technician performance in <?php echo htmlspecialchars($hod_department); ?> department</p>
    </div>
    <div>
        <button type="button" onclick="exportActivityPDF()" class="btn btn-danger btn-sm">
            <i class="fas fa-file-pdf"></i> Export PDF
        </button>
        <button type="button" onclick="exportActivityExcel()" class="btn btn-success btn-sm">
            <i class="fas fa-file-excel"></i> Export Excel
        </button>
    </div>
</div>

<!-- Date Range Filter -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">From Date:</label>
                <input type="date" class="form-control" name="date_from" value="<?php echo $date_from; ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">To Date:</label>
                <input type="date" class="form-control" name="date_to" value="<?php echo $date_to; ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter"></i> Apply Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Summary Statistics -->
<div class="row g-4 mb-4">
    <div class="col-md-2">
        <div class="card stat-card" style="background: linear-gradient(135deg, #667eea, #764ba2);">
            <i class="fas fa-chart-line stat-icon"></i>
            <div class="stat-value"><?php echo $total_activities; ?></div>
            <div class="stat-label">Total Activities</div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card stat-card" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
            <i class="fas fa-check-circle stat-icon"></i>
            <div class="stat-value"><?php echo $total_requests; ?></div>
            <div class="stat-label">Requests Approved</div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card stat-card" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
            <i class="fas fa-box stat-icon"></i>
            <div class="stat-value"><?php echo $total_items; ?></div>
            <div class="stat-label">Items Added</div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card stat-card" style="background: linear-gradient(135deg, #fa709a, #fee140);">
            <i class="fas fa-undo stat-icon"></i>
            <div class="stat-value"><?php echo $total_returns; ?></div>
            <div class="stat-label">Returns Processed</div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card stat-card" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
            <i class="fas fa-tools stat-icon"></i>
            <div class="stat-value"><?php echo $total_maintenance; ?></div>
            <div class="stat-label">Maintenance Done</div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card stat-card" style="background: linear-gradient(135deg, #a8edea, #fed6e3);">
            <i class="fas fa-users stat-icon" style="color: #333;"></i>
            <div class="stat-value"><?php echo count($staff); ?></div>
            <div class="stat-label">Staff Members</div>
        </div>
    </div>
</div>

<!-- Staff Performance Table -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Staff Performance Summary</h5>
    </div>
    <div class="card-body">
        <?php if (empty($staff)): ?>
            <p class="text-muted text-center py-4">No staff members found in this department</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover" id="staffTable">
                <thead>
                    <tr>
                        <th>Staff Member</th>
                        <th>Total Activities</th>
                        <th>Requests Approved</th>
                        <th>Items Added</th>
                        <th>Returns Processed</th>
                        <th>Maintenance</th>
                        <th>Performance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($staff as $member): 
                        $stats = $staff_stats[$member['user_id']];
                        $total_tasks = $stats['requests_approved'] + $stats['items_added'] + $stats['returns_processed'] + $stats['maintenance_done'];
                        
                        // Calculate performance rating
                        if ($total_tasks >= 50) $performance = 'Excellent';
                        elseif ($total_tasks >= 30) $performance = 'Good';
                        elseif ($total_tasks >= 15) $performance = 'Average';
                        else $performance = 'Low';
                        
                        $badge_color = $performance == 'Excellent' ? 'success' : 
                                      ($performance == 'Good' ? 'info' : 
                                      ($performance == 'Average' ? 'warning' : 'danger'));
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($member['full_name']); ?></strong><br>
                            <small class="text-muted"><?php echo htmlspecialchars($member['email']); ?></small>
                        </td>
                        <td><?php echo $stats['activities']; ?></td>
                        <td><?php echo $stats['requests_approved']; ?></td>
                        <td><?php echo $stats['items_added']; ?></td>
                        <td><?php echo $stats['returns_processed']; ?></td>
                        <td><?php echo $stats['maintenance_done']; ?></td>
                        <td>
                            <span class="badge bg-<?php echo $badge_color; ?>">
                                <?php echo $performance; ?>
                            </span>
                            <br><small class="text-muted"><?php echo $total_tasks; ?> tasks</small>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Activities -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-history"></i> Recent Activities</h5>
    </div>
    <div class="card-body">
        <?php if (empty($recent_activities)): ?>
            <p class="text-muted text-center py-4">No recent activities</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm table-hover" id="activitiesTable">
                <thead>
                    <tr>
                        <th>Date/Time</th>
                        <th>Staff Member</th>
                        <th>Action</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_activities as $activity): ?>
                    <tr>
                        <td><?php echo date('M d, Y h:i A', strtotime($activity['timestamp'])); ?></td>
                        <td><?php echo htmlspecialchars($activity['full_name']); ?></td>
                        <td>
                            <span class="badge bg-primary">
                                <?php echo htmlspecialchars($activity['action']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($activity['details']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Define export functions first (before document.ready)
window.exportActivityPDF = function() {
    console.log('PDF Export clicked');
    window.open('staff_activity_export_pdf.php?date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>', '_blank');
};

window.exportActivityExcel = function() {
    console.log('Excel Export clicked');
    let csv = [];
    csv.push('SLIMS - Science Laboratory Inventory Management System');
    csv.push('<?php echo INSTITUTION; ?> - <?php echo FACULTY; ?>');
    csv.push('');
    csv.push('Staff Activity Report - <?php echo $hod_department; ?> Department');
    csv.push('Period: <?php echo date("M d, Y", strtotime($date_from)); ?> to <?php echo date("M d, Y", strtotime($date_to)); ?>');
    csv.push('Generated: <?php echo date("F d, Y h:i A"); ?>');
    csv.push('Prepared By: <?php echo htmlspecialchars($_SESSION['full_name']); ?>');
    csv.push('');
    
    csv.push('Summary:');
    csv.push('Total Activities,<?php echo $total_activities; ?>');
    csv.push('Requests Approved,<?php echo $total_requests; ?>');
    csv.push('Items Added,<?php echo $total_items; ?>');
    csv.push('Returns Processed,<?php echo $total_returns; ?>');
    csv.push('Maintenance Done,<?php echo $total_maintenance; ?>');
    csv.push('Staff Members,<?php echo count($staff); ?>');
    csv.push('');
    
    const headers = ['Staff Member', 'Email', 'Total Activities', 'Requests Approved', 'Items Added', 'Returns Processed', 'Maintenance', 'Total Tasks', 'Performance'];
    csv.push(headers.join(','));
    
    <?php foreach ($staff as $member): 
        $stats = $staff_stats[$member['user_id']];
        $total_tasks = $stats['requests_approved'] + $stats['items_added'] + $stats['returns_processed'] + $stats['maintenance_done'];
        if ($total_tasks >= 50) $performance = 'Excellent';
        elseif ($total_tasks >= 30) $performance = 'Good';
        elseif ($total_tasks >= 15) $performance = 'Average';
        else $performance = 'Low';
    ?>
    csv.push([
        '<?php echo addslashes($member['full_name']); ?>',
        '<?php echo addslashes($member['email']); ?>',
        '<?php echo $stats['activities']; ?>',
        '<?php echo $stats['requests_approved']; ?>',
        '<?php echo $stats['items_added']; ?>',
        '<?php echo $stats['returns_processed']; ?>',
        '<?php echo $stats['maintenance_done']; ?>',
        '<?php echo $total_tasks; ?>',
        '<?php echo $performance; ?>'
    ].map(cell => '"' + cell + '"').join(','));
    <?php endforeach; ?>
    
    csv.push('');
    csv.push('SLIMS - Science Laboratory Inventory Management System');
    csv.push('<?php echo INSTITUTION; ?> - <?php echo FACULTY; ?> - <?php echo CAMPUS; ?>');
    
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', 'staff_activity_<?php echo $hod_department; ?>_<?php echo date("Y-m-d"); ?>.csv');
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};

// Initialize DataTables after export functions are defined
$(document).ready(function() {
    $('#staffTable').DataTable({
        order: [[6, 'desc']],
        pageLength: 10
    });
    
    $('#activitiesTable').DataTable({
        order: [[0, 'desc']],
        pageLength: 25
    });
});
</script>

<?php 
closeDBConnection($conn);
require_once 'includes/footer.php'; 
?>
