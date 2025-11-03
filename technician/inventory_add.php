<?php
$page_title = 'Add Inventory Item';
require_once 'includes/header.php';

$conn = getDBConnection();
$tech_department = $_SESSION['department'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_item'])) {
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
    
    $stmt = $conn->prepare("INSERT INTO inventory_items (item_name, serial_number, category, department, quantity, unit, minimum_quantity, location, condition_status, supplier, description, expiry_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssisssssssi", $item_name, $serial_number, $category, $tech_department, $quantity, $unit, $minimum_quantity, $location, $condition_status, $supplier, $description, $expiry_date, $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], 'Add Inventory Item', "Added new item: $item_name");
        $_SESSION['success'] = 'Item added successfully!';
        header('Location: inventory.php');
        exit();
    } else {
        $_SESSION['error'] = 'Failed to add item.';
    }
    $stmt->close();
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
        <h2 class="mb-1"><i class="fas fa-plus-circle text-primary"></i> Add Inventory Item</h2>
        <p class="text-muted mb-0">Add new item to <?php echo htmlspecialchars($tech_department); ?> department inventory</p>
    </div>
    <a href="inventory.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to Inventory
    </a>
</div>

<!-- Add Item Form -->
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Item Name *</label>
                    <input type="text" class="form-control" name="item_name" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Serial Number *</label>
                    <input type="text" class="form-control" name="serial_number" placeholder="e.g., SN-2025-001" required>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Category *</label>
                    <select class="form-select" name="category" required>
                        <option value="">Select Category</option>
                        <?php foreach ($ITEM_CATEGORIES as $cat): ?>
                            <option value="<?php echo $cat; ?>"><?php echo $cat; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Quantity *</label>
                    <input type="number" class="form-control" name="quantity" min="0" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Unit *</label>
                    <input type="text" class="form-control" name="unit" placeholder="e.g., pieces, liters" required>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Minimum Quantity *</label>
                    <input type="number" class="form-control" name="minimum_quantity" min="0" required>
                    <small class="text-muted">Alert threshold for low stock</small>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Location *</label>
                    <input type="text" class="form-control" name="location" placeholder="e.g., Lab A, Shelf 3" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Condition Status *</label>
                    <select class="form-select" name="condition_status" required>
                        <option value="">Select Condition</option>
                        <?php foreach ($CONDITION_STATUS as $status): ?>
                            <option value="<?php echo $status; ?>"><?php echo $status; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-12 mb-3">
                    <label class="form-label">Expiry Date</label>
                    <input type="date" class="form-control" name="expiry_date">
                    <small class="text-muted">For chemicals, reagents, etc.</small>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Supplier</label>
                <input type="text" class="form-control" name="supplier" placeholder="Supplier name">
            </div>
            
            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="3" placeholder="Item description, specifications, etc."></textarea>
            </div>
            
            <div class="text-end">
                <a href="inventory.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" name="add_item" class="btn btn-primary">
                    <i class="fas fa-save"></i> Add Item
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
