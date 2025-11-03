<?php

$page_title = 'Dashboard';
require_once 'includes/header.php';

$conn = getDBConnection();

// Get technician's department
$tech_department = $_SESSION['department'];

// Get statistics
$total_items = $conn->query("SELECT COUNT(*) as count FROM inventory_items WHERE deleted_at IS NULL AND department = '$tech_department'")->fetch_assoc()['count'];
$low_stock = $conn->query("SELECT COUNT(*) as count FROM inventory_items WHERE deleted_at IS NULL AND department = '$tech_department' AND quantity <= minimum_quantity")->fetch_assoc()['count'];
$pending_requests = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE status = 'Pending' AND department = '$tech_department'")->fetch_assoc()['count'];
$pending_maintenance = $conn->query("SELECT COUNT(*) as count FROM maintenance_records mr 
                                    JOIN inventory_items ii ON mr.item_id = ii.item_id 
                                    WHERE mr.deleted_at IS NULL AND mr.status != 'Completed' 
                                    AND ii.department = '$tech_department'")->fetch_assoc()['count'];

// Get items currently issued (not returned)
$items_issued = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                              JOIN lab_requests lr ON ri.request_id = lr.request_id 
                              WHERE lr.department = '$tech_department' 
                              AND ri.is_returned = 0 
                              AND ri.quantity_issued IS NOT NULL")->fetch_assoc()['count'];

// Get overdue returns
$overdue_returns = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                                JOIN lab_requests lr ON ri.request_id = lr.request_id 
                                WHERE lr.department = '$tech_department' 
                                AND ri.is_returned = 0 
                                AND ri.expected_return_date < CURDATE() 
                                AND ri.quantity_issued IS NOT NULL")->fetch_assoc()['count'];

// Recent requests
$recent_requests = array();
$result = $conn->query("SELECT lr.*, u.full_name as requester_name 
                       FROM lab_requests lr 
                       JOIN users u ON lr.requester_id = u.user_id 
                       WHERE lr.department = '$tech_department'
                       ORDER BY lr.created_at DESC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $recent_requests[] = $row;
}

// Low stock items
$low_stock_items = array();
$result = $conn->query("SELECT * FROM inventory_items 
                       WHERE deleted_at IS NULL AND department = '$tech_department' 
                       AND quantity <= minimum_quantity 
                       ORDER BY quantity ASC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $low_stock_items[] = $row;
}

// Upcoming maintenance
$upcoming_maintenance = array();
$result = $conn->query("SELECT mr.*, ii.item_name, ii.item_code 
                       FROM maintenance_records mr
                       JOIN inventory_items ii ON mr.item_id = ii.item_id
                       WHERE mr.deleted_at IS NULL AND ii.department = '$tech_department'
                       AND mr.next_maintenance_date IS NOT NULL 
                       AND mr.next_maintenance_date >= CURDATE()
                       ORDER BY mr.next_maintenance_date ASC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $upcoming_maintenance[] = $row;
}

// Items about to expire (within 30 days)
$expiring_items = array();
$result = $conn->query("SELECT * FROM inventory_items 
                       WHERE deleted_at IS NULL AND department = '$tech_department' 
                       AND expiry_date IS NOT NULL 
                       AND DATEDIFF(expiry_date, CURDATE()) <= 30 
                       AND DATEDIFF(expiry_date, CURDATE()) >= 0
                       ORDER BY expiry_date ASC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $expiring_items[] = $row;
}

// Get expiring items count
$expiring_count = $conn->query("SELECT COUNT(*) as count FROM inventory_items 
                                WHERE deleted_at IS NULL AND department = '$tech_department' 
                                AND expiry_date IS NOT NULL 
                                AND DATEDIFF(expiry_date, CURDATE()) <= 30 
                                AND DATEDIFF(expiry_date, CURDATE()) >= 0")->fetch_assoc()['count'];
?>

<!-- Page Header -->
<div class="mb-4">
    <h2 class="mb-1"><i class="fas fa-tachometer-alt text-primary"></i> Technician Dashboard</h2>
    <p class="text-muted mb-0">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>! - <?php echo $tech_department; ?> Department</p>
</div>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #667eea, #764ba2);">
            <i class="fas fa-boxes stat-icon"></i>
            <div class="stat-value"><?php echo $total_items; ?></div>
            <div class="stat-label">Total Items</div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #fa709a, #fee140);">
            <i class="fas fa-exclamation-triangle stat-icon"></i>
            <div class="stat-value"><?php echo $low_stock; ?></div>
            <div class="stat-label">Low Stock Items</div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
            <i class="fas fa-clipboard-list stat-icon"></i>
            <div class="stat-value"><?php echo $pending_requests; ?></div>
            <div class="stat-label">Pending Requests</div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
            <i class="fas fa-tools stat-icon"></i>
            <div class="stat-value"><?php echo $pending_maintenance; ?></div>
            <div class="stat-label">Pending Maintenance</div>
        </div>
    </div>
</div>

<!-- New Row: Item Returns Statistics -->
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="stat-card" style="background: linear-gradient(135deg, #a8edea, #fed6e3);">
            <i class="fas fa-box-open stat-icon"></i>
            <div class="stat-value"><?php echo $items_issued; ?></div>
            <div class="stat-label">Items Currently Issued</div>
            <a href="item_returns.php?filter=issued" class="btn btn-sm btn-light mt-2">
                <i class="fas fa-eye"></i> View Details
            </a>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="stat-card" style="background: linear-gradient(135deg, #ff9a9e, #fecfef);">
            <i class="fas fa-clock stat-icon"></i>
            <div class="stat-value"><?php echo $overdue_returns; ?></div>
            <div class="stat-label">Overdue Returns</div>
            <?php if ($overdue_returns > 0): ?>
                <a href="item_returns.php?filter=overdue" class="btn btn-sm btn-warning mt-2">
                    <i class="fas fa-exclamation-circle"></i> Process Now
                </a>
            <?php else: ?>
                <span class="badge bg-success mt-2">All items on time!</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Overdue Returns Alert -->
<?php if ($overdue_returns > 0): ?>
<div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
    <i class="fas fa-exclamation-triangle"></i>
    <strong>Attention!</strong> You have <strong><?php echo $overdue_returns; ?></strong> overdue item return<?php echo $overdue_returns > 1 ? 's' : ''; ?>.
    <a href="item_returns.php?filter=overdue" class="alert-link">Click here to process them</a>.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Expiring Items Alert (if any) -->
<?php if ($expiring_count > 0): ?>
<div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
    <i class="fas fa-exclamation-triangle"></i>
    <strong>Warning!</strong> You have <strong><?php echo $expiring_count; ?></strong> item(s) expiring within the next 30 days.
    <a href="inventory.php?filter=expiring" class="alert-link">View expiring items</a>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Recent Requests -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-clipboard-list"></i> Recent Requests</h5>
            </div>
            <div class="card-body">
                <?php if (empty($recent_requests)): ?>
                    <p class="text-muted text-center py-3">No recent requests</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_requests as $request): ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($request['request_code']); ?></h6>
                                    <p class="mb-1 small text-muted">
                                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($request['requester_name']); ?>
                                    </p>
                                    <p class="mb-0 small">
                                        <i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($request['created_at'])); ?>
                                    </p>
                                </div>
                                <span class="badge bg-<?php echo getStatusBadgeClass($request['status']); ?>">
                                    <?php echo $request['status']; ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center mt-3">
                        <a href="requests.php" class="btn btn-sm btn-outline-primary">View All Requests</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Low Stock Items -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-exclamation-triangle text-warning"></i> Low Stock Alert</h5>
            </div>
            <div class="card-body">
                <?php if (empty($low_stock_items)): ?>
                    <p class="text-muted text-center py-3">No low stock items</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($low_stock_items as $item): ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($item['item_name']); ?></h6>
                                    <p class="mb-0 small text-muted">
                                        Code: <?php echo htmlspecialchars($item['item_code']); ?>
                                    </p>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-warning text-dark">
                                        <?php echo $item['quantity']; ?> / <?php echo $item['minimum_quantity']; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center mt-3">
                        <a href="inventory.php" class="btn btn-sm btn-outline-warning">View Inventory</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Expiring Items & Upcoming Maintenance -->
<div class="row g-4 mt-1">
    <!-- Expiring Items -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-calendar-times text-danger"></i> Items Expiring Soon</h5>
            </div>
            <div class="card-body">
                <?php if (empty($expiring_items)): ?>
                    <p class="text-muted text-center py-3">No items expiring in the next 30 days</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>Item Name</th>
                                    <th>Code</th>
                                    <th>Expiry Date</th>
                                    <th>Days Left</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($expiring_items as $item): 
                                    $days_left = floor((strtotime($item['expiry_date']) - time()) / 86400);
                                    $badge_class = $days_left <= 7 ? 'bg-danger' : ($days_left <= 14 ? 'bg-warning text-dark' : 'bg-info');
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                    <td><small><?php echo htmlspecialchars($item['item_code']); ?></small></td>
                                    <td><?php echo date('M d, Y', strtotime($item['expiry_date'])); ?></td>
                                    <td>
                                        <span class="badge <?php echo $badge_class; ?>">
                                            <?php echo $days_left; ?> days
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-3">
                        <a href="inventory.php?filter=expiring" class="btn btn-sm btn-outline-danger">View All Expiring Items</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Upcoming Maintenance -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-wrench"></i> Upcoming Maintenance</h5>
            </div>
            <div class="card-body">
                <?php if (empty($upcoming_maintenance)): ?>
                    <p class="text-muted text-center py-3">No upcoming maintenance scheduled</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>Item Name</th>
                                    <th>Type</th>
                                    <th>Next Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($upcoming_maintenance as $maint): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($maint['item_name']); ?></td>
                                    <td><small><?php echo htmlspecialchars($maint['maintenance_type']); ?></small></td>
                                    <td><?php echo date('M d, Y', strtotime($maint['next_maintenance_date'])); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo getStatusBadgeClass($maint['status']); ?>">
                                            <?php echo $maint['status']; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-3">
                        <a href="maintenance.php" class="btn btn-sm btn-outline-primary">View All Maintenance</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>
