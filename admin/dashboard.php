<?php
$page_title = 'Admin Dashboard';
require_once 'includes/header.php';

$conn = getDBConnection();

// Get statistics
$stats = getDashboardStats($conn, 'admin', null);

// Get recent users
$recent_users = array();
$result = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $recent_users[] = $row;
}

// Get recent requests
$recent_requests = array();
$result = $conn->query("SELECT lr.*, u.full_name as requester_name 
                       FROM lab_requests lr 
                       JOIN users u ON lr.requester_id = u.user_id 
                       ORDER BY lr.created_at DESC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $recent_requests[] = $row;
}

// Get department statistics
$dept_stats = array();
$departments = array('Biology', 'Chemistry', 'Agriculture', 'Physics');
foreach ($departments as $dept) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM inventory_items WHERE department = ?");
    $stmt->bind_param("s", $dept);
    $stmt->execute();
    $dept_stats[$dept] = $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();
}

// Get item returns statistics
$items_issued = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                              JOIN lab_requests lr ON ri.request_id = lr.request_id 
                              WHERE ri.is_returned = 0 
                              AND ri.quantity_issued IS NOT NULL")->fetch_assoc()['count'];

$overdue_returns = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                                 JOIN lab_requests lr ON ri.request_id = lr.request_id 
                                 WHERE ri.is_returned = 0 
                                 AND ri.expected_return_date < CURDATE() 
                                 AND ri.quantity_issued IS NOT NULL")->fetch_assoc()['count'];
?>

<!-- Welcome Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="alert alert-primary border-0 shadow-sm">
            <h4 class="alert-heading mb-2">
                <i class="fas fa-hand-wave"></i> Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!
            </h4>
            <p class="mb-0">Here's what's happening in your laboratory management system today.</p>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white;">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-value"><?php echo $stats['total_users']; ?></div>
            <div class="stat-label">Total Users</div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c); color: white;">
                <i class="fas fa-boxes"></i>
            </div>
            <div class="stat-value"><?php echo $stats['total_items']; ?></div>
            <div class="stat-label">Inventory Items</div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe); color: white;">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div class="stat-value"><?php echo $stats['pending_requests']; ?></div>
            <div class="stat-label">Pending Requests</div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #fa709a, #fee140); color: white;">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-value"><?php echo $stats['low_stock']; ?></div>
            <div class="stat-label">Low Stock Items</div>
        </div>
    </div>
</div>

<!-- Item Returns Statistics -->
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #a8edea, #fed6e3); color: #333;">
                <i class="fas fa-box-open"></i>
            </div>
            <div class="stat-value"><?php echo $items_issued; ?></div>
            <div class="stat-label">Items Currently Issued</div>
            <a href="item_returns.php?filter=issued" class="btn btn-sm btn-outline-primary mt-2">
                <i class="fas fa-eye"></i> View Details
            </a>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #ff9a9e, #fecfef); color: white;">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-value"><?php echo $overdue_returns; ?></div>
            <div class="stat-label">Overdue Returns</div>
            <?php if ($overdue_returns > 0): ?>
                <a href="item_returns.php?filter=overdue" class="btn btn-sm btn-warning mt-2">
                    <i class="fas fa-exclamation-circle"></i> View Overdue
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
    <strong>Attention!</strong> There are <strong><?php echo $overdue_returns; ?></strong> overdue item return<?php echo $overdue_returns > 1 ? 's' : ''; ?> across all departments.
    <a href="item_returns.php?filter=overdue" class="alert-link">Click here to view them</a>.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-chart-bar text-primary"></i> Department Inventory Distribution</h5>
            </div>
            <div class="card-body">
                <canvas id="departmentChart" height="80"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-chart-pie text-primary"></i> User Distribution</h5>
            </div>
            <div class="card-body">
                <canvas id="userChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-users text-primary"></i> Recent Users</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Role</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_users as $user): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($user['full_name']); ?></strong></td>
                                <td><span class="badge bg-info"><?php echo ucfirst($user['role']); ?></span></td>
                                <td><?php echo htmlspecialchars($user['department']); ?></td>
                                <td>
                                    <?php if ($user['status'] == 'active'): ?>
                                    <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo formatDate($user['created_at']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white">
                <a href="users.php" class="btn btn-sm btn-outline-primary">View All Users</a>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-clipboard-list text-primary"></i> Recent Requests</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Code</th>
                                <th>Requester</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_requests as $request): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($request['request_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($request['requester_name']); ?></td>
                                <td><?php echo htmlspecialchars($request['request_type']); ?></td>
                                <td>
                                    <span class="badge <?php echo getStatusBadgeClass($request['status']); ?>">
                                        <?php echo htmlspecialchars($request['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo formatDate($request['request_date']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white">
                <a href="requests.php" class="btn btn-sm btn-outline-primary">View All Requests</a>
            </div>
        </div>
    </div>
</div>

<script>
// Department Chart
const deptCtx = document.getElementById('departmentChart').getContext('2d');
new Chart(deptCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_keys($dept_stats)); ?>,
        datasets: [{
            label: 'Number of Items',
            data: <?php echo json_encode(array_values($dept_stats)); ?>,
            backgroundColor: [
                'rgba(102, 126, 234, 0.8)',
                'rgba(118, 75, 162, 0.8)',
                'rgba(240, 147, 251, 0.8)',
                'rgba(245, 87, 108, 0.8)'
            ],
            borderColor: [
                'rgba(102, 126, 234, 1)',
                'rgba(118, 75, 162, 1)',
                'rgba(240, 147, 251, 1)',
                'rgba(245, 87, 108, 1)'
            ],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// User Distribution Chart
<?php
$user_counts = array();
$roles = array('admin', 'hod', 'technician', 'lecturer');
foreach ($roles as $role) {
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = '$role' AND status = 'active'");
    $user_counts[$role] = $result->fetch_assoc()['count'];
}
?>

const userCtx = document.getElementById('userChart').getContext('2d');
new Chart(userCtx, {
    type: 'doughnut',
    data: {
        labels: ['Admin', 'HOD', 'Technician', 'Lecturer'],
        datasets: [{
            data: <?php echo json_encode(array_values($user_counts)); ?>,
            backgroundColor: [
                'rgba(102, 126, 234, 0.8)',
                'rgba(118, 75, 162, 0.8)',
                'rgba(240, 147, 251, 0.8)',
                'rgba(245, 87, 108, 0.8)'
            ],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>

<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>
