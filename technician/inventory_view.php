<?php
$page_title = 'Item Details';
require_once 'includes/header.php';

$conn = getDBConnection();
$tech_department = $_SESSION['department'];

// Get item ID
if (!isset($_GET['id'])) {
    $_SESSION['error'] = 'Item ID not provided.';
    header('Location: inventory.php');
    exit();
}

$item_id = intval($_GET['id']);

// Fetch item details
$stmt = $conn->prepare("SELECT * FROM inventory_items WHERE item_id = ? AND department = ? AND deleted_at IS NULL");
$stmt->bind_param("is", $item_id, $tech_department);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['error'] = 'Item not found or access denied.';
    header('Location: inventory.php');
    exit();
}

$item = $result->fetch_assoc();
$stmt->close();

// Get transaction history
$transactions = array();
$stmt = $conn->prepare("SELECT it.*, u.full_name as performed_by_name 
                       FROM inventory_transactions it
                       LEFT JOIN users u ON it.performed_by = u.user_id
                       WHERE it.item_id = ?
                       ORDER BY it.transaction_date DESC
                       LIMIT 10");
$stmt->bind_param("i", $item_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $transactions[] = $row;
}
$stmt->close();

// Get maintenance history
$maintenance = array();
$stmt = $conn->prepare("SELECT mr.*, u.full_name as recorded_by_name 
                       FROM maintenance_records mr
                       LEFT JOIN users u ON mr.recorded_by = u.user_id
                       WHERE mr.item_id = ? AND mr.deleted_at IS NULL
                       ORDER BY mr.maintenance_date DESC
                       LIMIT 5");
$stmt->bind_param("i", $item_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $maintenance[] = $row;
}
$stmt->close();

// Calculate expiry status
$expiry_status = null;
$days_to_expiry = null;
if (!empty($item['expiry_date']) && $item['expiry_date'] != '0000-00-00') {
    $days_to_expiry = floor((strtotime($item['expiry_date']) - time()) / 86400);
    if ($days_to_expiry < 0) {
        $expiry_status = 'expired';
    } elseif ($days_to_expiry <= 7) {
        $expiry_status = 'critical';
    } elseif ($days_to_expiry <= 30) {
        $expiry_status = 'warning';
    } else {
        $expiry_status = 'good';
    }
}
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-box text-primary"></i> Item Details</h2>
        <p class="text-muted mb-0">View complete information about this inventory item</p>
    </div>
    <div>
        <a href="inventory.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Inventory
        </a>
        <a href="inventory_edit.php?id=<?php echo $item_id; ?>" class="btn btn-primary">
            <i class="fas fa-edit"></i> Edit Item
        </a>
    </div>
</div>

<div class="row">
    <!-- Item Information -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Item Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Serial Number:</strong>
                        <p class="text-muted"><code><?php echo htmlspecialchars($item['serial_number']); ?></code></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Item Name:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars($item['item_name']); ?></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Category:</strong>
                        <p class="text-muted">
                            <span class="badge bg-primary"><?php echo htmlspecialchars($item['category']); ?></span>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <strong>Department:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars($item['department']); ?></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <strong>Current Quantity:</strong>
                        <p class="text-muted">
                            <?php if ($item['quantity'] <= $item['minimum_quantity']): ?>
                                <span class="badge bg-danger fs-6"><?php echo $item['quantity']; ?> <?php echo htmlspecialchars($item['unit']); ?></span>
                            <?php else: ?>
                                <span class="fs-5"><?php echo $item['quantity']; ?> <?php echo htmlspecialchars($item['unit']); ?></span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="col-md-4">
                        <strong>Minimum Quantity:</strong>
                        <p class="text-muted"><?php echo $item['minimum_quantity']; ?> <?php echo htmlspecialchars($item['unit']); ?></p>
                    </div>
                    <div class="col-md-4">
                        <strong>Unit:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars($item['unit']); ?></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Location:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars($item['location']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Condition:</strong>
                        <p class="text-muted">
                            <span class="badge <?php echo getConditionBadgeClass($item['condition_status']); ?>">
                                <?php echo htmlspecialchars($item['condition_status']); ?>
                            </span>
                        </p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Expiry Date:</strong>
                        <p class="text-muted">
                            <?php if (!empty($item['expiry_date']) && $item['expiry_date'] != '0000-00-00'): ?>
                                <?php echo date('M d, Y', strtotime($item['expiry_date'])); ?>
                                <?php if ($expiry_status == 'expired'): ?>
                                    <br><span class="badge bg-danger">Expired (<?php echo abs($days_to_expiry); ?> days ago)</span>
                                <?php elseif ($expiry_status == 'critical'): ?>
                                    <br><span class="badge bg-danger">Critical: <?php echo $days_to_expiry; ?> days left</span>
                                <?php elseif ($expiry_status == 'warning'): ?>
                                    <br><span class="badge bg-warning text-dark">Warning: <?php echo $days_to_expiry; ?> days left</span>
                                <?php else: ?>
                                    <br><span class="badge bg-success"><?php echo $days_to_expiry; ?> days left</span>
                                <?php endif; ?>
                            <?php else: ?>
                                N/A
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <strong>Supplier:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars($item['supplier']); ?></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-12">
                        <strong>Description:</strong>
                        <p class="text-muted"><?php echo nl2br(htmlspecialchars($item['description'])); ?></p>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <strong>Created At:</strong>
                        <p class="text-muted"><?php echo formatDateTime($item['created_at']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Last Updated:</strong>
                        <p class="text-muted"><?php echo formatDateTime($item['updated_at']); ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Transaction History -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-exchange-alt"></i> Recent Transaction History</h5>
            </div>
            <div class="card-body">
                <?php if (empty($transactions)): ?>
                    <p class="text-muted text-center py-3">No transaction history available</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Quantity</th>
                                    <th>Previous</th>
                                    <th>New</th>
                                    <th>Performed By</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $trans): ?>
                                <tr>
                                    <td><?php echo formatDateTime($trans['transaction_date']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $trans['transaction_type'] == 'In' ? 'success' : 'warning'; ?>">
                                            <?php echo $trans['transaction_type']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $trans['quantity']; ?></td>
                                    <td><?php echo $trans['previous_quantity']; ?></td>
                                    <td><?php echo $trans['new_quantity']; ?></td>
                                    <td><?php echo htmlspecialchars($trans['performed_by_name']); ?></td>
                                    <td><?php echo htmlspecialchars($trans['remarks']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Maintenance History -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-wrench"></i> Maintenance History</h5>
            </div>
            <div class="card-body">
                <?php if (empty($maintenance)): ?>
                    <p class="text-muted text-center py-3">No maintenance records available</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th>Cost</th>
                                    <th>Status</th>
                                    <th>Next Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($maintenance as $maint): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($maint['maintenance_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($maint['maintenance_type']); ?></td>
                                    <td><?php echo htmlspecialchars($maint['description']); ?></td>
                                    <td>UGX <?php echo number_format($maint['cost']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo getStatusBadgeClass($maint['status']); ?>">
                                            <?php echo $maint['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo !empty($maint['next_maintenance_date']) && $maint['next_maintenance_date'] != '0000-00-00' ? date('M d, Y', strtotime($maint['next_maintenance_date'])) : 'N/A'; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Quick Stats & Actions -->
    <div class="col-lg-4">
        <!-- Stock Status -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-chart-pie"></i> Stock Status</h5>
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <?php 
                    $stock_percentage = ($item['quantity'] / max($item['minimum_quantity'], 1)) * 100;
                    $stock_color = $stock_percentage <= 100 ? 'danger' : 'success';
                    ?>
                    <div class="progress" style="height: 30px;">
                        <div class="progress-bar bg-<?php echo $stock_color; ?>" role="progressbar" 
                             style="width: <?php echo min($stock_percentage, 100); ?>%">
                            <?php echo round($stock_percentage); ?>%
                        </div>
                    </div>
                    <p class="mt-2 mb-0">
                        <?php if ($item['quantity'] <= $item['minimum_quantity']): ?>
                            <span class="badge bg-danger">Low Stock Alert</span>
                        <?php else: ?>
                            <span class="badge bg-success">Stock Level Good</span>
                        <?php endif; ?>
                    </p>
                </div>
                
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-bolt"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <a href="inventory_edit.php?id=<?php echo $item_id; ?>" class="btn btn-primary w-100 mb-2">
                    <i class="fas fa-edit"></i> Edit Item
                </a>
                <a href="maintenance.php?item_id=<?php echo $item_id; ?>" class="btn btn-info w-100 mb-2">
                    <i class="fas fa-wrench"></i> Add Maintenance
                </a>
                <button onclick="window.print()" class="btn btn-secondary w-100 mb-2">
                    <i class="fas fa-print"></i> Print Details
                </button>
                <a href="inventory.php" class="btn btn-outline-secondary w-100">
                    <i class="fas fa-arrow-left"></i> Back to Inventory
                </a>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .btn, .topbar, .sidebar, .card-header h5 i {
        display: none !important;
    }
    .main-content {
        margin-left: 0 !important;
        padding: 20px !important;
    }
}
</style>

<?php 
closeDBConnection($conn);
require_once 'includes/footer.php'; 
?>
