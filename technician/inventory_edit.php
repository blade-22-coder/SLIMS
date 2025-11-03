<?php
$page_title = 'Edit Inventory Item';
require_once 'includes/header.php';

$conn = getDBConnection();
$tech_department = $_SESSION['department'];
$item_id = intval(isset($_GET['id']) ? $_GET['id'] : 0);

// Handle update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_item'])) {
    $item_name = sanitizeInput($_POST['item_name']);
    $serial_number = sanitizeInput($_POST['serial_number']);
    $category = sanitizeInput($_POST['category']);
    $quantity = intval($_POST['quantity']);
    $unit = sanitizeInput($_POST['unit']);
    $minimum_quantity = intval($_POST['minimum_quantity']);
    $location = sanitizeInput($_POST['location']);
    $condition_status = sanitizeInput($_POST['condition_status']);
    $supplier = sanitizeInput($_POST['supplier']);
    $description = sanitizeInput($_POST['description']);
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : NULL;
    
    $stmt = $conn->prepare("UPDATE inventory_items SET 
                           item_name = ?, serial_number = ?, category = ?, 
                           quantity = ?, unit = ?, minimum_quantity = ?, location = ?, 
                           condition_status = ?, supplier = ?, description = ?, expiry_date = ? 
                           WHERE item_id = ? AND department = ?");
    $stmt->bind_param("sssissississis", $item_name, $serial_number, $category, 
                      $quantity, $unit, $minimum_quantity, $location, $condition_status, 
                      $supplier, $description, $expiry_date, $item_id, $tech_department);
    
    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], 'Update Inventory Item', "Updated item: $item_name");
        $_SESSION['success'] = 'Item updated successfully!';
        header('Location: inventory.php');
        exit();
    } else {
        $_SESSION['error'] = 'Failed to update item.';
    }
    $stmt->close();
}

// Fetch item details
$stmt = $conn->prepare("SELECT * FROM inventory_items WHERE item_id = ? AND department = ?");
$stmt->bind_param("is", $item_id, $tech_department);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$item) {
    $_SESSION['error'] = 'Item not found or access denied.';
    header('Location: inventory.php');
    exit();
}
?>

<!-- Display Messages -->
<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-edit text-primary"></i> Edit Inventory Item</h2>
        <p class="text-muted mb-0">Update item information</p>
    </div>
    <a href="inventory.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to Inventory
    </a>
</div>

<!-- Edit Item Form -->
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Item Name *</label>
                    <input type="text" class="form-control" name="item_name" value="<?php echo htmlspecialchars($item['item_name']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Serial Number *</label>
                    <input type="text" class="form-control" name="serial_number" value="<?php echo htmlspecialchars($item['serial_number']); ?>" placeholder="e.g., SN-2025-001" required>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Category *</label>
                    <select class="form-select" name="category" required>
                        <?php foreach ($ITEM_CATEGORIES as $cat): ?>
                            <option value="<?php echo $cat; ?>" <?php echo $item['category'] == $cat ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Quantity *</label>
                    <input type="number" class="form-control" name="quantity" value="<?php echo $item['quantity']; ?>" min="0" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Unit *</label>
                    <input type="text" class="form-control" name="unit" value="<?php echo htmlspecialchars($item['unit']); ?>" required>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Minimum Quantity *</label>
                    <input type="number" class="form-control" name="minimum_quantity" value="<?php echo $item['minimum_quantity']; ?>" min="0" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Location *</label>
                    <input type="text" class="form-control" name="location" value="<?php echo htmlspecialchars($item['location']); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Condition Status *</label>
                    <select class="form-select" name="condition_status" required>
                        <?php foreach ($CONDITION_STATUS as $status): ?>
                            <option value="<?php echo $status; ?>" <?php echo $item['condition_status'] == $status ? 'selected' : ''; ?>><?php echo $status; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-12 mb-3">
                    <label class="form-label">Expiry Date</label>
                    <input type="date" class="form-control" name="expiry_date" value="<?php echo isset($item['expiry_date']) ? $item['expiry_date'] : ''; ?>">
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Supplier</label>
                <input type="text" class="form-control" name="supplier" value="<?php echo htmlspecialchars(isset($item['supplier']) ? $item['supplier'] : ''); ?>">
            </div>
            
            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars(isset($item['description']) ? $item['description'] : ''); ?></textarea>
            </div>
            
            <div class="text-end">
                <a href="inventory.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" name="update_item" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Item
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
