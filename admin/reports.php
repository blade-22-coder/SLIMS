<?php
$page_title = 'Reports';
require_once 'includes/header.php';

$conn = getDBConnection();

// Add print styles
$extra_css = "
<style>
@media print {
    .sidebar, .topbar, .btn, .nav-tabs, .alert {
        display: none !important;
    }
    .main-content {
        margin-left: 0 !important;
        padding: 0 !important;
    }
    .card {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
        page-break-inside: avoid;
    }
    .card-header {
        background: #f8f9fa !important;
        border-bottom: 2px solid #667eea !important;
    }
    body {
        background: white !important;
    }
}
</style>
";

// Get report data
$report_data = array();

// Inventory summary by department
$dept_inventory = array();
$departments = array('Biology', 'Chemistry', 'Agriculture', 'Physics', 'General');
foreach ($departments as $dept) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count 
                           FROM inventory_items WHERE department = ? AND deleted_at IS NULL");
    if ($stmt) {
        $stmt->bind_param("s", $dept);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $dept_inventory[$dept] = $result;
        $stmt->close();
    } else {
        $dept_inventory[$dept] = array('count' => 0);
    }
}

// Request statistics
$request_stats = array();
$statuses = array('Pending', 'Approved by Technician', 'Approved by HOD', 'Completed', 'Rejected');
foreach ($statuses as $status) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM lab_requests WHERE status = ?");
    if ($stmt) {
        $stmt->bind_param("s", $status);
        $stmt->execute();
        $request_stats[$status] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();
    } else {
        $request_stats[$status] = 0;
    }
}

// User statistics
$user_stats = array();
$roles = array('admin', 'hod', 'technician', 'lecturer');
foreach ($roles as $role) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE role = ? AND status = 'active'");
    if ($stmt) {
        $stmt->bind_param("s", $role);
        $stmt->execute();
        $user_stats[$role] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();
    } else {
        $user_stats[$role] = 0;
    }
}

// Low stock items
$low_stock_items = array();
$result = $conn->query("SELECT * FROM inventory_items WHERE deleted_at IS NULL AND quantity <= minimum_quantity ORDER BY quantity ASC LIMIT 10");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $low_stock_items[] = $row;
    }
}

// Recent activity
$recent_activity = array();
$result = $conn->query("SELECT al.*, u.full_name, u.role 
                       FROM activity_logs al 
                       JOIN users u ON al.user_id = u.user_id 
                       ORDER BY al.created_at DESC LIMIT 20");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recent_activity[] = $row;
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-chart-bar text-primary"></i> System Reports</h2>
        <p class="text-muted mb-0">Comprehensive system reports and analytics</p>
    </div>
    <div>
        <button class="btn btn-success" onclick="printReport()">
            <i class="fas fa-print"></i> Print Report
        </button>
        <button class="btn btn-primary" onclick="exportToPDF()">
            <i class="fas fa-download"></i> Export PDF
        </button>
        <button class="btn btn-info" onclick="exportToExcel()">
            <i class="fas fa-file-excel"></i> Export Excel
        </button>
    </div>
</div>

<!-- Report Tabs -->
<ul class="nav nav-tabs mb-4" id="reportTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="inventory-tab" data-bs-toggle="tab" data-bs-target="#inventory" type="button">
            <i class="fas fa-boxes"></i> Inventory Report
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="requests-tab" data-bs-toggle="tab" data-bs-target="#requests" type="button">
            <i class="fas fa-clipboard-list"></i> Requests Report
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="users-tab" data-bs-toggle="tab" data-bs-target="#users" type="button">
            <i class="fas fa-users"></i> Users Report
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="activity-tab" data-bs-toggle="tab" data-bs-target="#activity" type="button">
            <i class="fas fa-history"></i> Activity Report
        </button>
    </li>
</ul>

<div class="tab-content" id="reportTabsContent">
    <!-- Inventory Report -->
    <div class="tab-pane fade show active" id="inventory" role="tabpanel">
        <div class="row g-4">
            <!-- Department Summary -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0"><i class="fas fa-building"></i> Inventory by Department</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Department</th>
                                        <th>Total Items</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($dept_inventory as $dept => $data): ?>
                                    <tr>
                                        <td><strong><?php echo $dept; ?></strong></td>
                                        <td><?php echo $data['count']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Low Stock Alert -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0"><i class="fas fa-exclamation-triangle text-warning"></i> Low Stock Alert</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <?php foreach ($low_stock_items as $item): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                                        <br><small class="text-muted"><?php echo $item['item_code']; ?></small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-warning"><?php echo $item['quantity']; ?> <?php echo $item['unit']; ?></span>
                                        <br><small class="text-muted">Min: <?php echo $item['minimum_quantity']; ?></small>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Requests Report -->
    <div class="tab-pane fade" id="requests" role="tabpanel">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-clipboard-list"></i> Request Statistics</h5>
            </div>
            <div class="card-body">
                <div class="row g-4 mb-4">
                    <?php foreach ($request_stats as $status => $count): ?>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $count; ?></div>
                            <div class="stat-label"><?php echo $status; ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <canvas id="requestsChart" height="80"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Users Report -->
    <div class="tab-pane fade" id="users" role="tabpanel">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-users"></i> User Statistics</h5>
            </div>
            <div class="card-body">
                <div class="row g-4 mb-4">
                    <?php foreach ($user_stats as $role => $count): ?>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $count; ?></div>
                            <div class="stat-label"><?php echo ucfirst($role); ?>s</div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <canvas id="usersChart" height="80"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Activity Report -->
    <div class="tab-pane fade" id="activity" role="tabpanel">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-history"></i> Recent Activity</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Date/Time</th>
                                <th>User</th>
                                <th>Role</th>
                                <th>Action</th>
                                <th>Description</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_activity as $activity): ?>
                            <tr>
                                <td><?php echo formatDateTime($activity['created_at']); ?></td>
                                <td><?php echo htmlspecialchars($activity['full_name']); ?></td>
                                <td><span class="badge bg-info"><?php echo ucfirst($activity['role']); ?></span></td>
                                <td><strong><?php echo htmlspecialchars($activity['action']); ?></strong></td>
                                <td><?php echo htmlspecialchars($activity['description']); ?></td>
                                <td><small><?php echo htmlspecialchars($activity['ip_address']); ?></small></td>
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
// Requests Chart
const requestsCtx = document.getElementById('requestsChart')?.getContext('2d');
if (requestsCtx) {
    new Chart(requestsCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_keys($request_stats)); ?>,
            datasets: [{
                label: 'Number of Requests',
                data: <?php echo json_encode(array_values($request_stats)); ?>,
                backgroundColor: 'rgba(102, 126, 234, 0.8)',
                borderColor: 'rgba(102, 126, 234, 1)',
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
}

// Users Chart
const usersCtx = document.getElementById('usersChart')?.getContext('2d');
if (usersCtx) {
    new Chart(usersCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_map('ucfirst', array_keys($user_stats))); ?>,
            datasets: [{
                label: 'Number of Users',
                data: <?php echo json_encode(array_values($user_stats)); ?>,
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
                    display: false
                }
            }
        }
    });
}

// Print Report
function printReport() {
    // Hide buttons before printing
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(btn => btn.style.display = 'none');
    
    window.print();
    
    // Show buttons after printing
    setTimeout(() => {
        buttons.forEach(btn => btn.style.display = '');
    }, 100);
}

// Export to PDF
function exportToPDF() {
    // Get active tab
    const activeTab = document.querySelector('.tab-pane.active');
    const tabName = activeTab.id;
    
    // Create a form to submit
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'export_pdf.php';
    form.target = '_blank';
    
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'report_type';
    input.value = tabName;
    form.appendChild(input);
    
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

// Export to Excel
function exportToExcel() {
    // Get active tab
    const activeTab = document.querySelector('.tab-pane.active');
    const table = activeTab.querySelector('table');
    
    if (!table) {
        alert('No table data to export');
        return;
    }
    
    // Convert table to CSV
    let csv = array();
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const csvRow = array();
        cols.forEach(col => {
            csvRow.push('"' + col.innerText.replace(/"/g, '""') + '"');
        });
        csv.push(csvRow.join(','));
    });
    
    // Download CSV
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'slims_report_' + new Date().getTime() + '.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}
</script>

<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>
