<?php
$page_title = 'Edit Inventory Item';

// Start session and load config BEFORE any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Require admin role
requireLogin();
requireRole(array('admin'));

$conn = getDBConnection();
$item_id = intval(isset($_GET['id']) ? $_GET['id'] : 0);

// Handle update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_item'])) {
    $item_name = sanitizeInput($_POST['item_name']);
    $serial_number = sanitizeInput($_POST['serial_number']);
    $category = sanitizeInput($_POST['category']);
    $department = sanitizeInput($_POST['department']);
    $quantity = intval($_POST['quantity']);
    $unit = sanitizeInput($_POST['unit']);
    $minimum_quantity = intval($_POST['minimum_quantity']);
    $location = sanitizeInput($_POST['location']);
    $condition_status = sanitizeInput($_POST['condition_status']);
    $supplier = sanitizeInput($_POST['supplier']);
    $description = sanitizeInput($_POST['description']);
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : NULL;
    
    $stmt = $conn->prepare("UPDATE inventory_items SET 
                           item_name = ?, serial_number = ?, category = ?, department = ?, 
                           quantity = ?, unit = ?, minimum_quantity = ?, location = ?, 
                           condition_status = ?, supplier = ?, description = ?, expiry_date = ? 
                           WHERE item_id = ?");
    $stmt->bind_param("ssssississssi", $item_name, $serial_number, $category, $department, 
                      $quantity, $unit, $minimum_quantity, $location, $condition_status, 
                      $supplier, $description, $expiry_date, $item_id);
    
    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], 'Update Inventory Item', "Updated item: $item_name");
        $_SESSION['success'] = 'Item updated successfully!';
        header('Location: inventory_details.php?id=' . $item_id);
        exit();
    } else {
        $_SESSION['error'] = 'Failed to update item.';
    }
    $stmt->close();
}

// Fetch item details
$stmt = $conn->prepare("SELECT * FROM inventory_items WHERE item_id = ?");
$stmt->bind_param("i", $item_id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$item) {
    $_SESSION['error'] = 'Item not found.';
    header('Location: inventory.php');
    exit();
}

require_once 'includes/header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-edit text-primary"></i> Edit Inventory Item</h2>
        <p class="text-muted mb-0">Update item information</p>
    </div>
    <a href="inventory_details.php?id=<?php echo $item_id; ?>" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to Details
    </a>
</div>

<!-- Alert Messages -->
<?php if (isset($_SESSION['error'])): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Edit Form -->
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="item_name" class="form-label">Item Name *</label>
                    <input type="text" class="form-control" name="item_name" 
                           value="<?php echo htmlspecialchars($item['item_name']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="serial_number" class="form-label">Serial Number *</label>
                    <input type="text" class="form-control" name="serial_number" 
                           value="<?php echo htmlspecialchars($item['serial_number']); ?>" placeholder="e.g., SN-2025-001" required>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="category" class="form-label">Category *</label>
                    <select class="form-select" name="category" required>
                        <option value="">Select Category</option>
                        <option value="Equipment" <?php echo $item['category'] == 'Equipment' ? 'selected' : ''; ?>>Equipment</option>
                        <option value="Chemicals" <?php echo $item['category'] == 'Chemicals' ? 'selected' : ''; ?>>Chemicals</option>
                        <option value="Glassware" <?php echo $item['category'] == 'Glassware' ? 'selected' : ''; ?>>Glassware</option>
                        <option value="Consumables" <?php echo $item['category'] == 'Consumables' ? 'selected' : ''; ?>>Consumables</option>
                        <option value="Tools" <?php echo $item['category'] == 'Tools' ? 'selected' : ''; ?>>Tools</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="department" class="form-label">Department *</label>
                    <select class="form-select" name="department" required>
                        <option value="">Select Department</option>
                        <option value="Biology" <?php echo $item['department'] == 'Biology' ? 'selected' : ''; ?>>Biology</option>
                        <option value="Chemistry" <?php echo $item['department'] == 'Chemistry' ? 'selected' : ''; ?>>Chemistry</option>
                        <option value="Agriculture" <?php echo $item['department'] == 'Agriculture' ? 'selected' : ''; ?>>Agriculture</option>
                        <option value="Physics" <?php echo $item['department'] == 'Physics' ? 'selected' : ''; ?>>Physics</option>
                        <option value="General" <?php echo $item['department'] == 'General' ? 'selected' : ''; ?>>General</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="condition_status" class="form-label">Condition *</label>
                    <select class="form-select" name="condition_status" required>
                        <option value="">Select Condition</option>
                        <option value="Good" <?php echo $item['condition_status'] == 'Good' ? 'selected' : ''; ?>>Good</option>
                        <option value="Fair" <?php echo $item['condition_status'] == 'Fair' ? 'selected' : ''; ?>>Fair</option>
                        <option value="Poor" <?php echo $item['condition_status'] == 'Poor' ? 'selected' : ''; ?>>Poor</option>
                        <option value="Damaged" <?php echo $item['condition_status'] == 'Damaged' ? 'selected' : ''; ?>>Damaged</option>
                    </select>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label for="quantity" class="form-label">Quantity *</label>
                    <input type="number" class="form-control" name="quantity" min="0" 
                           value="<?php echo $item['quantity']; ?>" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label for="unit" class="form-label">Unit *</label>
                    <input type="text" class="form-control" name="unit" 
                           value="<?php echo htmlspecialchars($item['unit']); ?>" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label for="minimum_quantity" class="form-label">Min. Quantity *</label>
                    <input type="number" class="form-control" name="minimum_quantity" min="0" 
                           value="<?php echo $item['minimum_quantity']; ?>" required>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="location" class="form-label">Location *</label>
                    <input type="text" class="form-control" name="location" 
                           value="<?php echo htmlspecialchars($item['location']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="expiry_date" class="form-label">Expiry Date <small class="text-muted">(for chemicals, etc.)</small></label>
                    <input type="date" class="form-control" name="expiry_date" 
                           value="<?php echo isset($item['expiry_date']) ? $item['expiry_date'] : ''; ?>">
                </div>
            </div>
            
            <div class="mb-3">
                <label for="supplier" class="form-label">Supplier</label>
                <input type="text" class="form-control" name="supplier" 
                       value="<?php echo htmlspecialchars(isset($item['supplier']) ? $item['supplier'] : ''); ?>">
            </div>
            
            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars(isset($item['description']) ? $item['description'] : ''); ?></textarea>
            </div>
            
            <div class="text-end">
                <a href="inventory_details.php?id=<?php echo $item_id; ?>" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" name="update_item" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Item
                </button>
            </div>
        </form>
    </div>
</div>

<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>
