<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';

// Handle maintenance actions before any output
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_maintenance'])) {
    $conn = getDBConnection();
    
    // Sanitize inputs
    $item_id = intval($_POST['item_id']);
    $maintenance_type = !empty($_POST['maintenance_type']) ? $conn->real_escape_string($_POST['maintenance_type']) : '';
    $description = !empty($_POST['description']) ? $conn->real_escape_string($_POST['description']) : '';
    $maintenance_date = !empty($_POST['maintenance_date']) ? $conn->real_escape_string($_POST['maintenance_date']) : date('Y-m-d');
    $performed_by = !empty($_POST['performed_by']) ? $conn->real_escape_string($_POST['performed_by']) : '';
    $cost = !empty($_POST['cost']) ? floatval($_POST['cost']) : 0.00;
    $status = !empty($_POST['status']) ? $conn->real_escape_string($_POST['status']) : 'Pending';
    
    // Prepare and execute the query
    $stmt = $conn->prepare("INSERT INTO maintenance_records 
                          (item_id, maintenance_type, description, maintenance_date, performed_by, cost, status, recorded_by) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssdsi", $item_id, $maintenance_type, $description, $maintenance_date, $performed_by, $cost, $status, $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        if (function_exists('logActivity')) {
            logActivity($conn, $_SESSION['user_id'], 'Add Maintenance Record', "Added maintenance for item ID: $item_id");
        }
        $_SESSION['success'] = 'Maintenance record added successfully!';
    } else {
        $_SESSION['error'] = 'Failed to add maintenance record: ' . $conn->error;
    }
    $stmt->close();
    
    // Redirect before any output
    header('Location: maintenance.php');
    exit();
}

// Set page title and include header
$page_title = 'Maintenance Management';
require_once 'includes/header.php';

// Get database connection
$conn = getDBConnection();

// Fetch all maintenance records
$maintenance_records = array();
$query = "SELECT mr.*, ii.item_name, ii.item_code, u.full_name as recorded_by_name
          FROM maintenance_records mr
          JOIN inventory_items ii ON mr.item_id = ii.item_id
          JOIN users u ON mr.recorded_by = u.user_id
          ORDER BY mr.maintenance_date DESC";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $maintenance_records[] = $row;
}

// Fetch inventory items for dropdown
$items = array();
$result = $conn->query("SELECT item_id, item_name, item_code FROM inventory_items ORDER BY item_name ASC");
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

// Get statistics
$total_maintenance = count($maintenance_records);
$scheduled = 0;
$completed = 0;
$pending = 0;
$total_cost = 0;
foreach ($maintenance_records as $record) {
    if ($record['status'] == 'Scheduled') $scheduled++;
    elseif ($record['status'] == 'Completed') $completed++;
    elseif ($record['status'] == 'Pending') $pending++;
    $total_cost += $record['cost'];
}
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-tools text-primary"></i> Maintenance Management</h2>
        <p class="text-muted mb-0">Track equipment maintenance and repairs</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMaintenanceModal">
        <i class="fas fa-plus"></i> Add Maintenance Record
    </button>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white;">
                <i class="fas fa-tools"></i>
            </div>
            <div class="stat-value"><?php echo $total_maintenance; ?></div>
            <div class="stat-label">Total Records</div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe); color: white;">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stat-value"><?php echo $scheduled; ?></div>
            <div class="stat-label">Scheduled</div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #fa709a, #fee140); color: white;">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-value"><?php echo $pending; ?></div>
            <div class="stat-label">Pending</div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c); color: white;">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="stat-value">UGX <?php echo number_format($total_cost); ?></div>
            <div class="stat-label">Total Cost</div>
        </div>
    </div>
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

<!-- Maintenance Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Item Code</th>
                        <th>Item Name</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Scheduled Date</th>
                        <th>Performed By</th>
                        <th>Cost</th>
                        <th>Status</th>
                        <th>Recorded By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($maintenance_records as $record): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($record['item_code']); ?></strong></td>
                        <td><?php echo htmlspecialchars($record['item_name']); ?></td>
                        <td><?php echo htmlspecialchars($record['maintenance_type']); ?></td>
                        <td><?php echo substr(htmlspecialchars($record['description']), 0, 50) . '...'; ?></td>
                        <td><?php echo formatDate($record['maintenance_date']); ?></td>
                        <td><?php echo htmlspecialchars($record['performed_by']); ?></td>
                        <td>UGX <?php echo number_format($record['cost']); ?></td>
                        <td>
                            <?php
                            $badge_class = 'bg-secondary';
                            if ($record['status'] == 'Completed') $badge_class = 'bg-success';
                            elseif ($record['status'] == 'Scheduled') $badge_class = 'bg-info';
                            elseif ($record['status'] == 'Pending') $badge_class = 'bg-warning';
                            ?>
                            <span class="badge <?php echo $badge_class; ?>">
                                <?php echo htmlspecialchars($record['status']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($record['recorded_by_name']); ?></td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-primary" 
                                        onclick="viewMaintenance(<?php echo $record['maintenance_id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Maintenance Modal -->
<div class="modal fade" id="addMaintenanceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Add Maintenance Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="item_id" class="form-label">Item *</label>
                            <select class="form-select" name="item_id" required>
                                <option value="">Select Item</option>
                                <?php foreach ($items as $item): ?>
                                <option value="<?php echo $item['item_id']; ?>">
                                    <?php echo htmlspecialchars($item['item_code'] . ' - ' . $item['item_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="maintenance_type" class="form-label">Maintenance Type *</label>
                            <select class="form-select" name="maintenance_type" required>
                                <option value="">Select Type</option>
                                <option value="Routine Maintenance">Routine Maintenance</option>
                                <option value="Repair">Repair</option>
                                <option value="Calibration">Calibration</option>
                                <option value="Cleaning">Cleaning</option>
                                <option value="Inspection">Inspection</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description *</label>
                        <textarea class="form-control" name="description" rows="3" required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="maintenance_date" class="form-label">Maintenance Date *</label>
                            <input type="date" class="form-control" name="maintenance_date" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="performed_by" class="form-label">Performed By *</label>
                            <input type="text" class="form-control" name="performed_by" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="cost" class="form-label">Cost (UGX)</label>
                            <input type="number" class="form-control" name="cost" min="0" step="0.01" value="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="status" class="form-label">Status *</label>
                        <select class="form-select" name="status" required>
                            <option value="Scheduled">Scheduled</option>
                            <option value="Pending">Pending</option>
                            <option value="Completed">Completed</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_maintenance" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Record
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function viewMaintenance(maintenanceId) {
    window.location.href = 'maintenance_details.php?id=' + maintenanceId;
}
</script>

<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>
