<?php
$page_title = 'Inventory Management';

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

// Handle inventory actions BEFORE including header
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_item'])) {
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
        
        $stmt = $conn->prepare("INSERT INTO inventory_items (item_name, serial_number, category, department, quantity, unit, minimum_quantity, location, condition_status, supplier, description, expiry_date) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssississss", $item_name, $serial_number, $category, $department, $quantity, $unit, $minimum_quantity, $location, $condition_status, $supplier, $description, $expiry_date);
        
        if ($stmt->execute()) {
            $new_item_id = $conn->insert_id;
            logActivity($conn, $_SESSION['user_id'], 'Add Inventory Item', "Added item: $item_name");
            
            // Check for low stock and create notification
            if ($quantity <= $minimum_quantity) {
                // Notify all admins about low stock
                $admin_result = $conn->query("SELECT user_id FROM users WHERE role = 'admin' AND status = 'active'");
                while ($admin = $admin_result->fetch_assoc()) {
                    createNotification($conn, $admin['user_id'], 
                        'Low Stock Alert', 
                        "Item '$item_name' ($serial_number) is low on stock. Current: $quantity, Minimum: $minimum_quantity", 
                        'warning', $new_item_id);
                }
            }
            
            // Check for expiring soon and create notification
            if ($expiry_date) {
                $days_until_expiry = (strtotime($expiry_date) - time()) / (60 * 60 * 24);
                if ($days_until_expiry <= 30 && $days_until_expiry >= 0) {
                    $admin_result = $conn->query("SELECT user_id FROM users WHERE role = 'admin' AND status = 'active'");
                    while ($admin = $admin_result->fetch_assoc()) {
                        createNotification($conn, $admin['user_id'], 
                            'Expiring Item Alert', 
                            "Item '$item_name' will expire in " . round($days_until_expiry) . " days", 
                            'warning', $new_item_id);
                    }
                }
            }
            
            $_SESSION['success'] = 'Inventory item added successfully!';
        } else {
            $_SESSION['error'] = 'Failed to add item. Item code may already exist.';
        }
        $stmt->close();
        header('Location: inventory.php');
        exit();
    }
    
    if (isset($_POST['delete_item'])) {
        $item_id = intval($_POST['item_id']);
        
        $stmt = $conn->prepare("DELETE FROM inventory_items WHERE item_id = ?");
        $stmt->bind_param("i", $item_id);
        
        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'Delete Inventory Item', "Deleted item ID: $item_id");
            $_SESSION['success'] = 'Item deleted successfully!';
        } else {
            $_SESSION['error'] = 'Failed to delete item.';
        }
        $stmt->close();
        
        header('Location: inventory.php');
        exit();
    }
}

// Fetch all items (no pagination)
$items = array();
$result = $conn->query("SELECT * FROM inventory_items WHERE deleted_at IS NULL ORDER BY item_name ASC");
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

// Get statistics (all items, not just current page)
$total_items_count_result = $conn->query("SELECT COUNT(*) as count FROM inventory_items WHERE deleted_at IS NULL");
$total_items_count = $total_items_count_result ? $total_items_count_result->fetch_assoc()['count'] : 0;

$low_stock_result = $conn->query("SELECT COUNT(*) as count FROM inventory_items WHERE deleted_at IS NULL AND quantity <= minimum_quantity");
$low_stock = $low_stock_result ? $low_stock_result->fetch_assoc()['count'] : 0;

// Total value removed - no longer tracking purchase price

$expiring_soon_result = $conn->query("SELECT COUNT(*) as count FROM inventory_items WHERE deleted_at IS NULL AND expiry_date IS NOT NULL AND DATEDIFF(expiry_date, CURDATE()) <= 30 AND DATEDIFF(expiry_date, CURDATE()) >= 0");
$expiring_soon = $expiring_soon_result ? $expiring_soon_result->fetch_assoc()['count'] : 0;

// NOW include header after all processing
require_once 'includes/header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-boxes text-primary"></i> Inventory Management</h2>
        <p class="text-muted mb-0">Manage laboratory equipment and supplies</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
        <i class="fas fa-plus"></i> Add New Item
    </button>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white;">
                <i class="fas fa-box"></i>
            </div>
            <div class="stat-value"><?php echo $total_items_count; ?></div>
            <div class="stat-label">Total Items</div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #fa709a, #fee140); color: white;">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-value"><?php echo $low_stock; ?></div>
            <div class="stat-label">Low Stock Items</div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #ff6b6b, #ee5a6f); color: white;">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-value"><?php echo $expiring_soon; ?></div>
            <div class="stat-label">Expiring Soon</div>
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

<!-- Inventory Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <div class="row align-items-center">
            <div class="col-md-3">
                <select id="categoryFilter" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    <?php
                    $categories = $conn->query("SELECT DISTINCT category FROM inventory_items WHERE deleted_at IS NULL ORDER BY category");
                    while ($cat = $categories->fetch_assoc()) {
                        echo '<option value="' . htmlspecialchars($cat['category']) . '">' . htmlspecialchars($cat['category']) . '</option>';
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-3">
                <select id="departmentFilter" class="form-select form-select-sm">
                    <option value="">All Departments</option>
                    <option value="Biology">Biology</option>
                    <option value="Chemistry">Chemistry</option>
                    <option value="Agriculture">Agriculture</option>
                    <option value="Physics">Physics</option>
                    <option value="General">General</option>
                </select>
            </div>
            <div class="col-md-3">
                <select id="conditionFilter" class="form-select form-select-sm">
                    <option value="">All Conditions</option>
                    <option value="Good">Good</option>
                    <option value="Fair">Fair</option>
                    <option value="Poor">Poor</option>
                    <option value="Damaged">Damaged</option>
                </select>
            </div>
            <div class="col-md-3">
                <select id="statusFilter" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="low_stock">Low Stock</option>
                    <option value="expiring">Expiring Soon</option>
                    <option value="expired">Expired</option>
                </select>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="inventoryTable">
                <thead class="table-light">
                    <tr>
                        <th>Serial Number</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Department</th>
                        <th>Quantity</th>
                        <th>Condition</th>
                        <th>Expiry Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): 
                        // Calculate expiry status
                        $expiry_status = '';
                        $expiry_class = '';
                        $days_until_expiry = null;
                        
                        if (!empty($item['expiry_date'])) {
                            $expiry = strtotime($item['expiry_date']);
                            $now = time();
                            $days_until_expiry = ($expiry - $now) / (60 * 60 * 24);
                            
                            if ($days_until_expiry < 0) {
                                $expiry_status = 'Expired';
                                $expiry_class = 'table-danger';
                            } elseif ($days_until_expiry <= 30) {
                                $expiry_status = 'Expiring Soon';
                                $expiry_class = 'table-warning';
                            }
                        }
                        
                        $row_class = '';
                        if ($expiry_class) {
                            $row_class = $expiry_class;
                        } elseif ($item['quantity'] <= $item['minimum_quantity']) {
                            $row_class = 'table-warning';
                        }
                    ?>
                    <tr class="<?php echo $row_class; ?>" 
                        data-category="<?php echo htmlspecialchars($item['category']); ?>"
                        data-department="<?php echo htmlspecialchars($item['department']); ?>"
                        data-condition="<?php echo htmlspecialchars($item['condition_status']); ?>"
                        data-status="<?php echo $item['quantity'] <= $item['minimum_quantity'] ? 'low_stock' : ''; ?> <?php echo $expiry_status == 'Expiring Soon' ? 'expiring' : ''; ?> <?php echo $expiry_status == 'Expired' ? 'expired' : ''; ?>">
                        <td><strong><?php echo htmlspecialchars($item['serial_number']); ?></strong></td>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td><?php echo htmlspecialchars($item['category']); ?></td>
                        <td><?php echo htmlspecialchars($item['department']); ?></td>
                        <td>
                            <strong><?php echo $item['quantity']; ?></strong> <?php echo htmlspecialchars($item['unit']); ?>
                            <?php if ($item['quantity'] <= $item['minimum_quantity']): ?>
                            <br><span class="badge bg-warning text-dark">Low Stock</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?php echo getConditionBadgeClass($item['condition_status']); ?>">
                                <?php echo htmlspecialchars($item['condition_status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($item['expiry_date'])): ?>
                                <?php echo formatDate($item['expiry_date']); ?>
                                <?php if ($expiry_status == 'Expired'): ?>
                                    <br><span class="badge bg-danger">Expired</span>
                                <?php elseif ($expiry_status == 'Expiring Soon'): ?>
                                    <br><span class="badge bg-warning text-dark"><?php echo round($days_until_expiry); ?> days left</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-primary" 
                                        onclick="viewItem(<?php echo $item['item_id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-outline-warning" 
                                        onclick="editItem(<?php echo $item['item_id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                                    <button type="submit" name="delete_item" 
                                            class="btn btn-outline-danger btn-sm"
                                            onclick="return confirm('Are you sure you want to delete this item?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Item Modal -->
<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Add New Inventory Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="item_name" class="form-label">Item Name *</label>
                            <input type="text" class="form-control" name="item_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="serial_number" class="form-label">Serial Number *</label>
                            <input type="text" class="form-control" name="serial_number" placeholder="e.g., SN-2025-001" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="category" class="form-label">Category *</label>
                            <select class="form-select" name="category" required>
                                <option value="">Select Category</option>
                                <option value="Equipment">Equipment</option>
                                <option value="Chemicals">Chemicals</option>
                                <option value="Glassware">Glassware</option>
                                <option value="Consumables">Consumables</option>
                                <option value="Tools">Tools</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="department" class="form-label">Department *</label>
                            <select class="form-select" name="department" required>
                                <option value="">Select Department</option>
                                <option value="Biology">Biology</option>
                                <option value="Chemistry">Chemistry</option>
                                <option value="Agriculture">Agriculture</option>
                                <option value="Physics">Physics</option>
                                <option value="General">General</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="condition_status" class="form-label">Condition *</label>
                            <select class="form-select" name="condition_status" required>
                                <option value="">Select Condition</option>
                                <option value="Good">Good</option>
                                <option value="Fair">Fair</option>
                                <option value="Poor">Poor</option>
                                <option value="Damaged">Damaged</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="quantity" class="form-label">Quantity *</label>
                            <input type="number" class="form-control" name="quantity" min="0" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="unit" class="form-label">Unit *</label>
                            <input type="text" class="form-control" name="unit" placeholder="e.g., Pieces, Kg, L" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="minimum_quantity" class="form-label">Min. Quantity *</label>
                            <input type="number" class="form-control" name="minimum_quantity" min="0" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="location" class="form-label">Location *</label>
                            <input type="text" class="form-control" name="location" placeholder="e.g., Lab Room 101" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="expiry_date" class="form-label">Expiry Date <small class="text-muted">(for chemicals, etc.)</small></label>
                            <input type="date" class="form-control" name="expiry_date">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="supplier" class="form-label">Supplier</label>
                        <input type="text" class="form-control" name="supplier">
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_item" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Item
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function viewItem(itemId) {
    window.location.href = 'inventory_details.php?id=' + itemId;
}

function editItem(itemId) {
    window.location.href = 'inventory_edit.php?id=' + itemId;
}

// Initialize DataTable
$(document).ready(function() {
    var table = $('#inventoryTable').DataTable({
        "pageLength": 10,
        "order": [[0, 'asc']],
        "language": {
            "search": "Search:",
            "lengthMenu": "Show _MENU_ entries",
            "info": "Showing _START_ to _END_ of _TOTAL_ items",
            "paginate": {
                "first": "First",
                "last": "Last",
                "next": "Next",
                "previous": "Previous"
            }
        },
        "dom": '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rtip'
    });
    
    // Category filter
    $('#categoryFilter').on('change', function() {
        var val = $(this).val();
        table.column(2).search(val ? '^' + val + '$' : '', true, false).draw();
    });
    
    // Department filter
    $('#departmentFilter').on('change', function() {
        var val = $(this).val();
        table.column(3).search(val ? '^' + val + '$' : '', true, false).draw();
    });
    
    // Condition filter
    $('#conditionFilter').on('change', function() {
        var val = $(this).val();
        table.column(5).search(val, false, false).draw();
    });
    
    // Status filter
    $('#statusFilter').on('change', function() {
        var val = $(this).val();
        if (val) {
            table.rows().every(function() {
                var row = this.node();
                var status = $(row).data('status');
                if (status && status.includes(val)) {
                    $(row).show();
                } else {
                    $(row).hide();
                }
            });
        } else {
            table.rows().every(function() {
                $(this.node()).show();
            });
        }
        table.draw(false);
    });
});
</script>

<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>
