<?php
$page_title = 'Inventory Item Details';
require_once 'includes/header.php';

$conn = getDBConnection();
$item_id = intval(isset($_GET['id']) ? $_GET['id'] : 0);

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
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-box text-primary"></i> Item Details</h2>
        <p class="text-muted mb-0">View complete information about this inventory item</p>
    </div>
    <div>
        <a href="inventory_edit.php?id=<?php echo $item_id; ?>" class="btn btn-warning">
            <i class="fas fa-edit"></i> Edit Item
        </a>
        <a href="inventory.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Inventory
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <!-- Item Information -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Item Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Item Name:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars($item['item_name']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Serial Number:</strong>
                        <p class="text-muted"><code><?php echo htmlspecialchars($item['serial_number']); ?></code></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Category:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars($item['category']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Department:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars($item['department']); ?></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <strong>Quantity:</strong>
                        <p class="text-muted">
                            <?php echo $item['quantity']; ?> <?php echo htmlspecialchars($item['unit']); ?>
                            <?php if ($item['quantity'] <= $item['minimum_quantity']): ?>
                            <span class="badge bg-warning">Low Stock</span>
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
                        <p>
                            <span class="badge <?php echo getConditionBadgeClass($item['condition_status']); ?>">
                                <?php echo htmlspecialchars($item['condition_status']); ?>
                            </span>
                        </p>
                    </div>
                </div>
                
                <div class="mb-3">
                    <strong>Description:</strong>
                    <p class="text-muted"><?php echo htmlspecialchars(isset($item['description']) ? $item['description'] : 'No description provided'); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Additional Information -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Additional Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-12">
                        <strong>Supplier:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars(isset($item['supplier']) ? $item['supplier'] : 'N/A'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <!-- Quick Stats -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-chart-pie"></i> Quick Stats</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>Stock Level:</span>
                        <strong><?php echo round(($item['quantity'] / max($item['minimum_quantity'], 1)) * 100); ?>%</strong>
                    </div>
                    <div class="progress">
                        <div class="progress-bar <?php echo $item['quantity'] <= $item['minimum_quantity'] ? 'bg-danger' : 'bg-success'; ?>" 
                             style="width: <?php echo min(100, round(($item['quantity'] / max($item['minimum_quantity'], 1)) * 100)); ?>%"></div>
                    </div>
                </div>
                
                <hr>
                
                <div class="mb-2">
                    <i class="fas fa-calendar text-muted"></i>
                    <strong>Added:</strong> <?php echo formatDate($item['created_at']); ?>
                </div>
                <div class="mb-2">
                    <i class="fas fa-clock text-muted"></i>
                    <strong>Last Updated:</strong> <?php echo formatDate($item['updated_at']); ?>
                </div>
            </div>
        </div>
        
        <!-- Actions -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-cog"></i> Actions</h5>
            </div>
            <div class="card-body">
                <a href="inventory_edit.php?id=<?php echo $item_id; ?>" class="btn btn-warning w-100 mb-2">
                    <i class="fas fa-edit"></i> Edit Item
                </a>
                <form method="POST" action="inventory.php" onsubmit="return confirm('Are you sure you want to delete this item?');">
                    <input type="hidden" name="item_id" value="<?php echo $item_id; ?>">
                    <button type="submit" name="delete_item" class="btn btn-danger w-100">
                        <i class="fas fa-trash"></i> Delete Item
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>
