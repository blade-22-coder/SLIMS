<?php
$page_title = 'Inventory Management';
require_once 'includes/header.php';

$conn = getDBConnection();
$tech_department = $_SESSION['department'];

// Handle delete action
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $item_id = intval($_GET['id']);
    
    // Soft delete - move to trash
    $stmt = $conn->prepare("UPDATE inventory_items SET deleted_at = NOW(), deleted_by = ? WHERE item_id = ? AND department = ?");
    $stmt->bind_param("iis", $_SESSION['user_id'], $item_id, $tech_department);
    
    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], 'Delete Inventory Item', "Deleted item ID: $item_id");
        $_SESSION['success'] = 'Item moved to trash successfully!';
    } else {
        $_SESSION['error'] = 'Failed to delete item.';
    }
    $stmt->close();
    header('Location: inventory.php');
    exit();
}

// Handle filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$filter_sql = '';
if ($filter == 'expiring') {
    $filter_sql = " AND expiry_date IS NOT NULL AND DATEDIFF(expiry_date, CURDATE()) <= 30 AND DATEDIFF(expiry_date, CURDATE()) >= 0";
} elseif ($filter == 'low_stock') {
    $filter_sql = " AND quantity <= minimum_quantity";
}

// Fetch department items
$items = array();
$result = $conn->query("SELECT * FROM inventory_items WHERE deleted_at IS NULL AND department = '$tech_department' $filter_sql ORDER BY item_name ASC");
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

// Get statistics
$total_items = count($items);

$low_stock_result = $conn->query("SELECT COUNT(*) as count FROM inventory_items WHERE deleted_at IS NULL AND department = '$tech_department' AND quantity <= minimum_quantity");
$low_stock = $low_stock_result ? $low_stock_result->fetch_assoc()['count'] : 0;

// Total value removed - no longer tracking purchase price

// Fetch ALL items for "Export All" functionality
$all_items = array();
$result_all = $conn->query("SELECT * FROM inventory_items WHERE deleted_at IS NULL AND department = '$tech_department' ORDER BY item_name ASC");
while ($row = $result_all->fetch_assoc()) {
    $all_items[] = $row;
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
        <h2 class="mb-1"><i class="fas fa-boxes text-primary"></i> Inventory Management</h2>
        <p class="text-muted mb-0">Manage <?php echo htmlspecialchars($tech_department); ?> department inventory</p>
    </div>
    <div>
        <div class="btn-group me-2">
            <button onclick="exportInventoryPDF()" class="btn btn-danger btn-sm">
                <i class="fas fa-file-pdf"></i> Export Current View (PDF)
            </button>
            <button onclick="exportAllInventoryPDF()" class="btn btn-outline-danger btn-sm">
                <i class="fas fa-file-pdf"></i> Export All Items (PDF)
            </button>
        </div>
        <div class="btn-group me-2">
            <button onclick="exportInventoryExcel()" class="btn btn-success btn-sm">
                <i class="fas fa-file-excel"></i> Export Current View (Excel)
            </button>
            <button onclick="exportAllInventoryExcel()" class="btn btn-outline-success btn-sm">
                <i class="fas fa-file-excel"></i> Export All Items (Excel)
            </button>
        </div>
        <a href="inventory_add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add New Item
        </a>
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

<!-- Filter Buttons -->
<div class="mb-3">
    <div class="btn-group" role="group">
        <a href="inventory.php" class="btn btn-sm <?php echo $filter == 'all' ? 'btn-primary' : 'btn-outline-primary'; ?>">
            <i class="fas fa-list"></i> All Items
        </a>
        <a href="inventory.php?filter=low_stock" class="btn btn-sm <?php echo $filter == 'low_stock' ? 'btn-warning' : 'btn-outline-warning'; ?>">
            <i class="fas fa-exclamation-triangle"></i> Low Stock
        </a>
        <a href="inventory.php?filter=expiring" class="btn btn-sm <?php echo $filter == 'expiring' ? 'btn-danger' : 'btn-outline-danger'; ?>">
            <i class="fas fa-calendar-times"></i> Expiring Soon
        </a>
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
                        <th>Expiry Date</th>
                        <th>Location</th>
                        <th>Condition</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): 
                        $is_expiring = false;
                        $days_to_expiry = null;
                        if (!empty($item['expiry_date']) && $item['expiry_date'] != '0000-00-00') {
                            $days_to_expiry = floor((strtotime($item['expiry_date']) - time()) / 86400);
                            $is_expiring = $days_to_expiry <= 30 && $days_to_expiry >= 0;
                        }
                    ?>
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
                        <td>
                            <?php if (!empty($item['expiry_date']) && $item['expiry_date'] != '0000-00-00'): ?>
                                <?php echo date('M d, Y', strtotime($item['expiry_date'])); ?>
                                <?php if ($is_expiring): ?>
                                    <br><small class="badge <?php echo $days_to_expiry <= 7 ? 'bg-danger' : 'bg-warning text-dark'; ?>">
                                        <?php echo $days_to_expiry; ?> days left
                                    </small>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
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
                        <td>
                            <a href="inventory_view.php?id=<?php echo $item['item_id']; ?>" class="btn btn-sm btn-info" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="inventory_edit.php?id=<?php echo $item['item_id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="inventory.php?delete=1&id=<?php echo $item['item_id']; ?>" class="btn btn-sm btn-danger" title="Delete" onclick="return confirm('Move this item to trash?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Export functions - defined in global scope
window.exportInventoryPDF = function() {
    window.open('inventory_export_pdf.php?filter=<?php echo $filter; ?>', '_blank');
};

window.exportAllInventoryPDF = function() {
    window.open('inventory_export_pdf.php?filter=all', '_blank');
};

$(document).ready(function() {
    $('#inventoryTable').DataTable({
        order: [[1, 'asc']],
        pageLength: 25
    });
});

window.exportInventoryExcel = function() {
    // Get table data
    let csv = [];
    csv.push('SLIMS - Science Laboratory Inventory Management System');
    csv.push('<?php echo INSTITUTION; ?> - <?php echo FACULTY; ?>');
    csv.push('');
    csv.push('Inventory Report - <?php echo $tech_department; ?> Department');
    csv.push('Generated: <?php echo date("F d, Y h:i A"); ?>');
    csv.push('Prepared By: <?php echo htmlspecialchars($_SESSION['full_name']); ?>');
    csv.push('');
    
    // Add headers
    const headers = ['Serial Number', 'Item Name', 'Category', 'Quantity', 'Unit', 'Expiry Date', 'Location', 'Condition', 'Supplier'];
    csv.push(headers.join(','));
    
    // Add data
    <?php foreach ($items as $item): ?>
    csv.push([
        '<?php echo addslashes($item['serial_number']); ?>',
        '<?php echo addslashes($item['item_name']); ?>',
        '<?php echo addslashes($item['category']); ?>',
        '<?php echo $item['quantity']; ?>',
        '<?php echo addslashes($item['unit']); ?>',
        '<?php echo !empty($item['expiry_date']) && $item['expiry_date'] != '0000-00-00' ? date('Y-m-d', strtotime($item['expiry_date'])) : 'N/A'; ?>',
        '<?php echo addslashes($item['location']); ?>',
        '<?php echo addslashes($item['condition_status']); ?>',
        '<?php echo addslashes($item['supplier']); ?>'
    ].map(cell => '"' + cell + '"').join(','));
    <?php endforeach; ?>
    
    // Add signature section
    csv.push('');
    csv.push('');
    csv.push('Signatures:');
    csv.push('');
    csv.push('Prepared By: Lab Technician,Name: <?php echo htmlspecialchars($_SESSION['full_name']); ?>,Date: <?php echo date("F d, Y"); ?>');
    csv.push('Verified By: Head of Department,Name: _______________________,Date: _______________________');
    csv.push('');
    csv.push('SLIMS - Science Laboratory Inventory Management System');
    csv.push('<?php echo INSTITUTION; ?> - <?php echo FACULTY; ?> - <?php echo CAMPUS; ?>');
    
    // Download CSV
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', 'inventory_<?php echo $tech_department; ?>_<?php echo date("Y-m-d"); ?>.csv');
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};

window.exportAllInventoryExcel = function() {
    // Export ALL items regardless of filter
    let csv = [];
    csv.push('SLIMS - Science Laboratory Inventory Management System');
    csv.push('<?php echo INSTITUTION; ?> - <?php echo FACULTY; ?>');
    csv.push('');
    csv.push('Complete Inventory Report - <?php echo $tech_department; ?> Department (ALL ITEMS)');
    csv.push('Generated: <?php echo date("F d, Y h:i A"); ?>');
    csv.push('Prepared By: <?php echo htmlspecialchars($_SESSION['full_name']); ?>');
    csv.push('');
    
    // Add headers
    const headers2 = ['Serial Number', 'Item Name', 'Category', 'Quantity', 'Unit', 'Expiry Date', 'Location', 'Condition', 'Supplier'];
    csv.push(headers2.join(','));
    
    // Add ALL items data
    <?php foreach ($all_items as $item): ?>
    csv.push([
        '<?php echo addslashes($item['serial_number']); ?>',
        '<?php echo addslashes($item['item_name']); ?>',
        '<?php echo addslashes($item['category']); ?>',
        '<?php echo $item['quantity']; ?>',
        '<?php echo addslashes($item['unit']); ?>',
        '<?php echo !empty($item['expiry_date']) && $item['expiry_date'] != '0000-00-00' ? date('Y-m-d', strtotime($item['expiry_date'])) : 'N/A'; ?>',
        '<?php echo addslashes($item['location']); ?>',
        '<?php echo addslashes($item['condition_status']); ?>',
        '<?php echo addslashes($item['supplier']); ?>'
    ].map(cell => '"' + cell + '"').join(','));
    <?php endforeach; ?>
    
    // Add signature section
    csv.push('');
    csv.push('');
    csv.push('Signatures:');
    csv.push('');
    csv.push('Prepared By: Lab Technician,Name: <?php echo htmlspecialchars($_SESSION['full_name']); ?>,Date: <?php echo date("F d, Y"); ?>');
    csv.push('Verified By: Head of Department,Name: _______________________,Date: _______________________');
    csv.push('');
    csv.push('SLIMS - Science Laboratory Inventory Management System');
    csv.push('<?php echo INSTITUTION; ?> - <?php echo FACULTY; ?> - <?php echo CAMPUS; ?>');
    
    // Download CSV
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', 'all_inventory_<?php echo $tech_department; ?>_<?php echo date("Y-m-d"); ?>.csv');
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};
</script>

<?php require_once 'includes/footer.php'; ?>
