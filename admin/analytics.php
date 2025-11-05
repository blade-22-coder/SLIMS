<?php
$page_title = 'Analytics Dashboard';
require_once 'includes/header.php';

$conn = getDBConnection();

// Get analytics data
// Monthly request trends (last 6 months)
$monthly_requests = array();
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM lab_requests WHERE DATE_FORMAT(request_date, '%Y-%m') = ?");
    $stmt->bind_param("s", $month);
    $stmt->execute();
    $monthly_requests[date('M Y', strtotime("-$i months"))] = $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();
}

// Department usage statistics
$dept_usage = array();
$departments = array('Biology', 'Chemistry', 'Agriculture', 'Physics');
foreach ($departments as $dept) {
    $stmt = $conn->prepare("SELECT COUNT(*) as requests FROM lab_requests WHERE department = ?");
    $stmt->bind_param("s", $dept);
    $stmt->execute();
    $dept_usage[$dept] = $stmt->get_result()->fetch_assoc()['requests'];
    $stmt->close();
}

// Top requested items
$top_items = array();
$result = $conn->query("SELECT ii.item_name, COUNT(ri.item_id) as request_count 
                       FROM request_items ri 
                       JOIN inventory_items ii ON ri.item_id = ii.item_id 
                       GROUP BY ri.item_id 
                       ORDER BY request_count DESC 
                       LIMIT 10");
while ($row = $result->fetch_assoc()) {
    $top_items[] = $row;
}

// User activity by role
$role_activity = array();
$roles = array('admin', 'hod', 'technician', 'lecturer');
foreach ($roles as $role) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM activity_logs al 
                           JOIN users u ON al.user_id = u.user_id 
                           WHERE u.role = ?");
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $role_activity[$role] = $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();
}

// Request approval time (average days)
$result = $conn->query("SELECT AVG(DATEDIFF(hod_approval_date, request_date)) as avg_days 
                       FROM lab_requests 
                       WHERE hod_approval_date IS NOT NULL");
$row = $result->fetch_assoc();
$avg_approval_time = round(isset($row['avg_days']) ? $row['avg_days'] : 0, 1);
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-chart-line text-primary"></i> Analytics Dashboard</h2>
        <p class="text-muted mb-0">Advanced analytics and insights</p>
    </div>
    <div>
        <button class="btn btn-outline-primary" onclick="refreshData()">
            <i class="fas fa-sync-alt"></i> Refresh Data
        </button>
    </div>
</div>

<!-- Key Metrics -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white;">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-value"><?php echo $avg_approval_time; ?> days</div>
            <div class="stat-label">Avg. Approval Time</div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe); color: white;">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-value"><?php echo array_sum($monthly_requests); ?></div>
            <div class="stat-label">Total Requests (6 months)</div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #fa709a, #fee140); color: white;">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-value"><?php echo array_sum($role_activity); ?></div>
            <div class="stat-label">Total Activities</div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c); color: white;">
                <i class="fas fa-fire"></i>
            </div>
            <div class="stat-value"><?php echo count($top_items); ?></div>
            <div class="stat-label">Most Requested Items</div>
        </div>
    </div>
</div>

<!-- Charts Row 1 -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-chart-area"></i> Request Trends (Last 6 Months)</h5>
            </div>
            <div class="card-body">
                <canvas id="trendsChart" height="80"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-chart-pie"></i> Department Usage</h5>
            </div>
            <div class="card-body">
                <canvas id="departmentPieChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row 2 -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-star"></i> Top 10 Requested Items</h5>
            </div>
            <div class="card-body">
                <canvas id="topItemsChart" height="120"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-users-cog"></i> User Activity by Role</h5>
            </div>
            <div class="card-body">
                <canvas id="roleActivityChart" height="120"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Statistics -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-list"></i> Top Requested Items Details</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Item Name</th>
                                <th>Requests</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $rank = 1; foreach ($top_items as $item): ?>
                            <tr>
                                <td><?php echo $rank++; ?></td>
                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                <td><span class="badge bg-primary"><?php echo $item['request_count']; ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-building"></i> Department Statistics</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Department</th>
                                <th>Requests</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_dept_requests = array_sum($dept_usage);
                            foreach ($dept_usage as $dept => $count): 
                                $percentage = $total_dept_requests > 0 ? round(($count / $total_dept_requests) * 100, 1) : 0;
                            ?>
                            <tr>
                                <td><strong><?php echo $dept; ?></strong></td>
                                <td><span class="badge bg-info"><?php echo $count; ?></span></td>
                                <td>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar" role="progressbar" 
                                             style="width: <?php echo $percentage; ?>%">
                                            <?php echo $percentage; ?>%
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Request Trends Chart
const trendsCtx = document.getElementById('trendsChart').getContext('2d');
new Chart(trendsCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_keys($monthly_requests)); ?>,
        datasets: [{
            label: 'Number of Requests',
            data: <?php echo json_encode(array_values($monthly_requests)); ?>,
            borderColor: 'rgba(102, 126, 234, 1)',
            backgroundColor: 'rgba(102, 126, 234, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4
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

// Department Pie Chart
const deptPieCtx = document.getElementById('departmentPieChart').getContext('2d');
new Chart(deptPieCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_keys($dept_usage)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_values($dept_usage)); ?>,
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

// Top Items Chart
const topItemsCtx = document.getElementById('topItemsChart').getContext('2d');
new Chart(topItemsCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($top_items, 'item_name')); ?>,
        datasets: [{
            label: 'Request Count',
            data: <?php echo json_encode(array_column($top_items, 'request_count')); ?>,
            backgroundColor: 'rgba(79, 172, 254, 0.8)',
            borderColor: 'rgba(79, 172, 254, 1)',
            borderWidth: 2
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                display: false
            }
        }
    }
});

// Role Activity Chart
const roleActivityCtx = document.getElementById('roleActivityChart').getContext('2d');
new Chart(roleActivityCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_map('ucfirst', array_keys($role_activity))); ?>,
        datasets: [{
            label: 'Activities',
            data: <?php echo json_encode(array_values($role_activity)); ?>,
            backgroundColor: [
                'rgba(100, 126, 234, 0.8)',
                'rgba(100, 75, 162, 0.8)',
                'rgba(200, 147, 251, 0.8)',
                'rgba(200, 87, 108, 0.8)'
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
        }
    }
});

function refreshData() {
    location.reload();
}
</script>

<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>
