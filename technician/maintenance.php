<?php
$page_title = 'Maintenance Records';
require_once 'includes/header.php';

$conn = getDBConnection();
$tech_department = $_SESSION['department'];

// Handle add maintenance record
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_maintenance'])) {
    $item_id = intval($_POST['item_id']);
    $maintenance_type = sanitizeInput($_POST['maintenance_type']);
    $maintenance_date = $_POST['maintenance_date'];
    $description = sanitizeInput($_POST['description']);
    $cost = floatval($_POST['cost']);
    $performed_by = sanitizeInput($_POST['performed_by']);
    $next_maintenance_date = !empty($_POST['next_maintenance_date']) ? $_POST['next_maintenance_date'] : NULL;
    $status = sanitizeInput($_POST['status']);
    
    $stmt = $conn->prepare("INSERT INTO maintenance_records (item_id, maintenance_type, maintenance_date, description, cost, performed_by, next_maintenance_date, status, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssdsssi", $item_id, $maintenance_type, $maintenance_date, $description, $cost, $performed_by, $next_maintenance_date, $status, $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], 'Add Maintenance Record', "Added maintenance record for item ID: $item_id");
        $_SESSION['success'] = 'Maintenance record added successfully!';
    } else {
        $_SESSION['error'] = 'Failed to add maintenance record.';
    }
    $stmt->close();
    header('Location: maintenance.php');
    exit();
}

// Fetch maintenance records for department
$maintenance_records = array();
$query = "SELECT mr.*, ii.item_name, ii.item_code, u.full_name as recorded_by_name
          FROM maintenance_records mr
          JOIN inventory_items ii ON mr.item_id = ii.item_id
          JOIN users u ON mr.recorded_by = u.user_id
          WHERE mr.deleted_at IS NULL AND ii.department = '$tech_department'
          ORDER BY mr.maintenance_date DESC";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $maintenance_records[] = $row;
}

// Fetch department items for dropdown
$items = array();
$result = $conn->query("SELECT item_id, item_name, item_code FROM inventory_items WHERE deleted_at IS NULL AND department = '$tech_department' ORDER BY item_name ASC");
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

// Get statistics
$total_maintenance = count($maintenance_records);
$scheduled = 0;
$completed = 0;
$pending = 0;
foreach ($maintenance_records as $record) {
    if ($record['status'] == 'Scheduled') $scheduled++;
    if ($record['status'] == 'Completed') $completed++;
    if ($record['status'] == 'Pending') $pending++;
}
?>

<!-- Display Messages -->
<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-tools text-primary"></i> Maintenance Records</h2>
        <p class="text-muted mb-0">Track equipment maintenance and repairs</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMaintenanceModal">
        <i class="fas fa-plus"></i> Add Maintenance Record
    </button>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #667eea, #764ba2);">
            <i class="fas fa-tools stat-icon"></i>
            <div class="stat-label">Total Records</div>
            <div class="stat-value"><?php echo $total_maintenance; ?></div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #fbc531, #e58e26);">
            <i class="fas fa-clock stat-icon"></i>
            <div class="stat-label">Scheduled</div>
            <div class="stat-value"><?php echo $scheduled; ?></div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
            <i class="fas fa-check-circle stat-icon"></i>
            <div class="stat-label">Completed</div>
            <div class="stat-value"><?php echo $completed; ?></div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
            <i class="fas fa-hourglass-half stat-icon"></i>
            <div class="stat-label">Pending</div>
            <div class="stat-value"><?php echo $pending; ?></div>
        </div>
    </div>
</div>

<!-- Maintenance Records Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-list"></i> Maintenance Records</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="maintenanceTable">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Cost (UGX)</th>
                        <th>Performed By</th>
                        <th>Status</th>
                        <th>Next Maintenance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($maintenance_records as $record): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($record['item_name']); ?></strong><br>
                            <small class="text-muted"><?php echo htmlspecialchars($record['item_code']); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($record['maintenance_type']); ?></td>
                        <td><?php echo formatDate($record['maintenance_date']); ?></td>
                        <td><?php echo htmlspecialchars($record['description']); ?></td>
                        <td><?php echo number_format($record['cost']); ?></td>
                        <td><?php echo htmlspecialchars($record['performed_by']); ?></td>
                        <td>
                            <?php
                            $badge_class = 'bg-secondary';
                            if ($record['status'] == 'Completed') $badge_class = 'bg-success';
                            elseif ($record['status'] == 'Scheduled') $badge_class = 'bg-warning';
                            elseif ($record['status'] == 'Pending') $badge_class = 'bg-info';
                            ?>
                            <span class="badge <?php echo $badge_class; ?>">
                                <?php echo htmlspecialchars($record['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php 
                            if ($record['next_maintenance_date']) {
                                echo formatDate($record['next_maintenance_date']);
                            } else {
                                echo '<span class="text-muted">N/A</span>';
                            }
                            ?>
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
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Add Maintenance Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Item *</label>
                            <select class="form-select" name="item_id" required>
                                <option value="">Select Item</option>
                                <?php foreach ($items as $item): ?>
                                    <option value="<?php echo $item['item_id']; ?>">
                                        <?php echo htmlspecialchars($item['item_name'] . ' (' . $item['item_code'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Maintenance Type *</label>
                            <select class="form-select" name="maintenance_type" required>
                                <option value="">Select Type</option>
                                <option value="Routine Maintenance">Routine Maintenance</option>
                                <option value="Repair">Repair</option>
                                <option value="Calibration">Calibration</option>
                                <option value="Inspection">Inspection</option>
                                <option value="Cleaning">Cleaning</option>
                                <option value="Replacement">Replacement</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Maintenance Date *</label>
                            <input type="date" class="form-control" name="maintenance_date" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Cost (UGX) *</label>
                            <input type="number" class="form-control" name="cost" step="0.01" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Performed By *</label>
                            <input type="text" class="form-control" name="performed_by" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                <option value="Scheduled">Scheduled</option>
                                <option value="Completed">Completed</option>
                                <option value="Pending">Pending</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description *</label>
                        <textarea class="form-control" name="description" rows="3" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Next Maintenance Date</label>
                        <input type="date" class="form-control" name="next_maintenance_date">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_maintenance" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Record
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#maintenanceTable').DataTable({
        order: [[2, 'desc']],
        pageLength: 25
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
