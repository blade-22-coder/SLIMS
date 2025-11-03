<?php
$page_title = 'Department Reports';
require_once 'includes/header.php';

$conn = getDBConnection();
$tech_department = $_SESSION['department'];

// Inventory summary
$inventory_stats = array();
$result = $conn->query("SELECT category, COUNT(*) as count, SUM(quantity) as total_qty 
                       FROM inventory_items 
                       WHERE deleted_at IS NULL AND department = '$tech_department' 
                       GROUP BY category");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $inventory_stats[] = $row;
    }
}

// Request statistics
$request_stats = array();
$statuses = array('Pending', 'Approved by Technician', 'Approved by HOD', 'Completed', 'Rejected');
foreach ($statuses as $status) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM lab_requests WHERE status = ? AND department = ?");
    $stmt->bind_param("ss", $status, $tech_department);
    $stmt->execute();
    $request_stats[$status] = $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();
}

// Low stock items
$low_stock_items = array();
$result = $conn->query("SELECT * FROM inventory_items WHERE deleted_at IS NULL AND department = '$tech_department' AND quantity <= minimum_quantity ORDER BY quantity ASC LIMIT 10");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $low_stock_items[] = $row;
    }
}
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-chart-bar text-primary"></i> Department Reports</h2>
        <p class="text-muted mb-0"><?php echo htmlspecialchars($tech_department); ?> Department Statistics</p>
    </div>
    <div>
        <a href="reports_export_pdf.php" class="btn btn-danger" target="_blank">
            <i class="fas fa-file-pdf"></i> Export PDF
        </a>
        <a href="reports_export_excel.php" class="btn btn-success">
            <i class="fas fa-file-excel"></i> Export Excel
        </a>
    </div>
</div>

<!-- Inventory by Category -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-boxes"></i> Inventory by Category</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th class="text-end">Item Count</th>
                        <th class="text-end">Total Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inventory_stats as $row): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($row['category']); ?></strong></td>
                        <td class="text-end"><?php echo number_format($row['count']); ?></td>
                        <td class="text-end"><?php echo number_format($row['total_qty']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Request Statistics -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-clipboard-list"></i> Request Statistics</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th class="text-end">Count</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($request_stats as $status => $count): ?>
                    <tr>
                        <td>
                            <span class="badge <?php echo getStatusBadgeClass($status); ?>">
                                <?php echo htmlspecialchars($status); ?>
                            </span>
                        </td>
                        <td class="text-end"><strong><?php echo $count; ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Low Stock Alert -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-exclamation-triangle text-warning"></i> Low Stock Items</h5>
    </div>
    <div class="card-body">
        <?php if (count($low_stock_items) > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Serial Number</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th class="text-end">Current Qty</th>
                        <th class="text-end">Min Qty</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($low_stock_items as $item): ?>
                    <tr>
                        <td><strong><code><?php echo htmlspecialchars($item['serial_number']); ?></code></strong></td>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td><?php echo htmlspecialchars($item['category']); ?></td>
                        <td class="text-end">
                            <span class="badge bg-danger"><?php echo $item['quantity']; ?></span>
                        </td>
                        <td class="text-end"><?php echo $item['minimum_quantity']; ?></td>
                        <td>
                            <span class="badge bg-warning">Low Stock</span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="text-muted mb-0">No low stock items at the moment.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
