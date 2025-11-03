<?php
$page_title = 'Inventory Management';
require_once 'includes/header.php';

$conn = getDBConnection();
$tech_department = $_SESSION['department'];

// Fetch department items
$items = array();
$result = $conn->query("SELECT * FROM inventory_items WHERE deleted_at IS NULL AND department = '$tech_department' ORDER BY item_name ASC");
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

// Get statistics
$total_items = count($items);

$low_stock_result = $conn->query("SELECT COUNT(*) as count FROM inventory_items WHERE deleted_at IS NULL AND department = '$tech_department' AND quantity <= minimum_quantity");
$low_stock = $low_stock_result ? $low_stock_result->fetch_assoc()['count'] : 0;

// Total value removed - no longer tracking purchase price
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-boxes text-primary"></i> Inventory Management</h2>
        <p class="text-muted mb-0">Manage <?php echo htmlspecialchars($tech_department); ?> department inventory</p>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #667eea, #764ba2);">
            <i class="fas fa-boxes stat-icon"></i>
            <div class="stat-label">Total Items</div>
            <div class="stat-value"><?php echo $total_items; ?></div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
            <i class="fas fa-exclamation-triangle stat-icon"></i>
            <div class="stat-label">Low Stock Items</div>
            <div class="stat-value"><?php echo $low_stock; ?></div>
        </div>
    </div>
</div>

<!-- Inventory Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-list"></i> Inventory Items</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="inventoryTable">
                <thead>
                    <tr>
                        <th>Serial Number</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Quantity</th>
                        <th>Unit</th>
                        <th>Location</th>
                        <th>Condition</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><strong><code><?php echo htmlspecialchars($item['serial_number']); ?></code></strong></td>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td><?php echo htmlspecialchars($item['category']); ?></td>
                        <td>
                            <?php if ($item['quantity'] <= $item['minimum_quantity']): ?>
                                <span class="badge bg-danger"><?php echo $item['quantity']; ?></span>
                            <?php else: ?>
                                <?php echo $item['quantity']; ?>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($item['unit']); ?></td>
                        <td><?php echo htmlspecialchars($item['location']); ?></td>
                        <td>
                            <span class="badge <?php echo getConditionBadgeClass($item['condition_status']); ?>">
                                <?php echo htmlspecialchars($item['condition_status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($item['quantity'] <= $item['minimum_quantity']): ?>
                                <span class="badge bg-warning">Low Stock</span>
                            <?php else: ?>
                                <span class="badge bg-success">In Stock</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#inventoryTable').DataTable({
        order: [[1, 'asc']],
        pageLength: 25
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
