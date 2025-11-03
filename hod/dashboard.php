<?php
$page_title = 'Dashboard';
require_once 'includes/header.php';

$conn = getDBConnection();
$hod_department = $_SESSION['department'];

// Get statistics
$total_items = $conn->query("SELECT COUNT(*) as count FROM inventory_items WHERE deleted_at IS NULL AND department = '$hod_department'")->fetch_assoc()['count'];
$low_stock = $conn->query("SELECT COUNT(*) as count FROM inventory_items WHERE deleted_at IS NULL AND department = '$hod_department' AND quantity <= minimum_quantity")->fetch_assoc()['count'];
$pending_requests = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE status = 'Approved by Technician' AND department = '$hod_department'")->fetch_assoc()['count'];
$total_requests = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE department = '$hod_department'")->fetch_assoc()['count'];

// Get item returns statistics
$items_issued = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                              JOIN lab_requests lr ON ri.request_id = lr.request_id 
                              WHERE lr.department = '$hod_department' 
                              AND ri.is_returned = 0 
                              AND ri.quantity_issued IS NOT NULL")->fetch_assoc()['count'];

$overdue_returns = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                                 JOIN lab_requests lr ON ri.request_id = lr.request_id 
                                 WHERE lr.department = '$hod_department' 
                                 AND ri.is_returned = 0 
                                 AND ri.expected_return_date < CURDATE() 
                                 AND ri.quantity_issued IS NOT NULL")->fetch_assoc()['count'];

// Get budget statistics (if table exists)
$budget_allocated = 0;
$budget_spent = 0;
$budget_result = $conn->query("SHOW TABLES LIKE 'budget_allocations'");
if ($budget_result && $budget_result->num_rows > 0) {
    $budget_data = $conn->query("SELECT SUM(allocated_amount) as allocated, SUM(spent_amount) as spent 
                                 FROM budget_allocations 
                                 WHERE department = '$hod_department' 
                                 AND fiscal_year = YEAR(CURDATE())")->fetch_assoc();
    $budget_allocated = isset($budget_data['allocated']) ? $budget_data['allocated'] : 0;
    $budget_spent = isset($budget_data['spent']) ? $budget_data['spent'] : 0;
}

// Get maintenance statistics
$maintenance_due = $conn->query("SELECT COUNT(*) as count FROM maintenance_records mr 
                                JOIN inventory_items ii ON mr.item_id = ii.item_id 
                                WHERE mr.deleted_at IS NULL 
                                AND ii.department = '$hod_department'
                                AND mr.next_maintenance_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                                AND mr.status != 'Completed'")->fetch_assoc()['count'];

// Recent requests
$recent_requests = array();
$result = $conn->query("SELECT lr.*, u.full_name as requester_name 
                       FROM lab_requests lr 
                       JOIN users u ON lr.requester_id = u.user_id 
                       WHERE lr.department = '$hod_department'
                       ORDER BY lr.created_at DESC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $recent_requests[] = $row;
}
?>

<div class="mb-4">
    <h2 class="mb-1">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h2>
    <p class="text-muted">Head of Department - <?php echo htmlspecialchars($hod_department); ?></p>
</div>

<!-- Quick Actions -->
<?php if ($pending_requests > 0): ?>
<div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
    <i class="fas fa-exclamation-circle"></i>
    <strong>Action Required!</strong> You have <strong><?php echo $pending_requests; ?></strong> request<?php echo $pending_requests > 1 ? 's' : ''; ?> awaiting your approval.
    <a href="requests.php?filter=pending" class="alert-link">Review now</a>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($overdue_returns > 0): ?>
<div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
    <i class="fas fa-exclamation-triangle"></i>
    <strong>Overdue Items!</strong> There are <strong><?php echo $overdue_returns; ?></strong> overdue item return<?php echo $overdue_returns > 1 ? 's' : ''; ?> in your department.
    <a href="item_returns.php?filter=overdue" class="alert-link">View details</a>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Statistics Cards Row 1 -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #667eea, #764ba2);">
            <i class="fas fa-boxes stat-icon"></i>
            <div class="stat-label">Total Items</div>
            <div class="stat-value"><?php echo $total_items; ?></div>
            <a href="inventory.php" class="btn btn-sm btn-light mt-2">View Inventory</a>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
            <i class="fas fa-exclamation-triangle stat-icon"></i>
            <div class="stat-label">Low Stock</div>
            <div class="stat-value"><?php echo $low_stock; ?></div>
            <?php if ($low_stock > 0): ?>
                <a href="inventory.php?filter=low_stock" class="btn btn-sm btn-warning mt-2">View Items</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #fbc531, #e58e26);">
            <i class="fas fa-clock stat-icon"></i>
            <div class="stat-label">Pending Approval</div>
            <div class="stat-value"><?php echo $pending_requests; ?></div>
            <?php if ($pending_requests > 0): ?>
                <a href="requests.php?filter=pending" class="btn btn-sm btn-primary mt-2">Approve Now</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
            <i class="fas fa-clipboard-list stat-icon"></i>
            <div class="stat-label">Total Requests</div>
            <div class="stat-value"><?php echo $total_requests; ?></div>
            <a href="requests.php" class="btn btn-sm btn-light mt-2">View All</a>
        </div>
    </div>
</div>

<!-- Statistics Cards Row 2 - Item Returns & Budget -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #a8edea, #fed6e3);">
            <i class="fas fa-box-open stat-icon" style="color: #333;"></i>
            <div class="stat-label">Items Issued</div>
            <div class="stat-value"><?php echo $items_issued; ?></div>
            <a href="item_returns.php?filter=issued" class="btn btn-sm btn-outline-primary mt-2">View Details</a>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #ff9a9e, #fecfef);">
            <i class="fas fa-undo stat-icon"></i>
            <div class="stat-label">Overdue Returns</div>
            <div class="stat-value"><?php echo $overdue_returns; ?></div>
            <?php if ($overdue_returns > 0): ?>
                <a href="item_returns.php?filter=overdue" class="btn btn-sm btn-danger mt-2">View Overdue</a>
            <?php else: ?>
                <span class="badge bg-success mt-2">All on time!</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
            <i class="fas fa-dollar-sign stat-icon"></i>
            <div class="stat-label">Budget Used</div>
            <div class="stat-value">
                <?php 
                if ($budget_allocated > 0) {
                    $percentage = ($budget_spent / $budget_allocated) * 100;
                    echo number_format($percentage, 1) . '%';
                } else {
                    echo 'N/A';
                }
                ?>
            </div>
            <?php if ($budget_allocated > 0): ?>
                <small class="text-white">$<?php echo number_format($budget_spent, 0); ?> / $<?php echo number_format($budget_allocated, 0); ?></small>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #fa709a, #fee140);">
            <i class="fas fa-tools stat-icon"></i>
            <div class="stat-label">Maintenance Due</div>
            <div class="stat-value"><?php echo $maintenance_due; ?></div>
            <?php if ($maintenance_due > 0): ?>
                <a href="maintenance.php" class="btn btn-sm btn-warning mt-2">View Schedule</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Recent Requests -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-clipboard-list"></i> Recent Requests</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Request ID</th>
                        <th>Requester</th>
                        <th>Date</th>
                        <th>Purpose</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_requests as $request): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($request['request_code']); ?></strong></td>
                        <td><?php echo htmlspecialchars($request['requester_name']); ?></td>
                        <td><?php echo formatDate($request['request_date']); ?></td>
                        <td><?php echo htmlspecialchars($request['purpose']); ?></td>
                        <td>
                            <span class="badge <?php echo getStatusBadgeClass($request['status']); ?>">
                                <?php echo htmlspecialchars($request['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
