<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

requireLogin();
requireRole(['technician', 'admin']);

$conn = getDBConnection();
$tech_department = $_SESSION['department'];
$request_id = intval(isset($_GET['id']) ? $_GET['id'] : 0);

// Handle item release
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['release_items'])) {
    $items_to_release = $_POST['items'];
    $expected_return_date = $_POST['expected_return_date'];
    
    $conn->begin_transaction();
    
    try {
        $all_released = true;
        
        foreach ($items_to_release as $request_item_id => $item_data) {
            $quantity_to_issue = intval($item_data['quantity_issued']);
            $serial_number = sanitizeInput($item_data['serial_number']);
            
            if ($quantity_to_issue > 0) {
                // Update request_items
                $stmt = $conn->prepare("UPDATE request_items 
                                       SET quantity_issued = ?, 
                                           serial_number_issued = ?,
                                           issue_date = NOW(), 
                                           expected_return_date = ?
                                       WHERE request_item_id = ?");
                $stmt->bind_param("issi", $quantity_to_issue, $serial_number, $expected_return_date, $request_item_id);
                $stmt->execute();
                $stmt->close();
                
                // Get item_id for inventory update
                $item_result = $conn->query("SELECT item_id FROM request_items WHERE request_item_id = $request_item_id");
                $item_row = $item_result->fetch_assoc();
                $item_id = $item_row['item_id'];
                
                // Set user ID for trigger
                $conn->query("SET @current_user_id = " . $_SESSION['user_id']);
                
                // Update inventory (trigger will handle this, but we do it manually for safety)
                $stmt = $conn->prepare("UPDATE inventory_items 
                                       SET quantity = quantity - ?,
                                           released_quantity = released_quantity + ?
                                       WHERE item_id = ?");
                $stmt->bind_param("iii", $quantity_to_issue, $quantity_to_issue, $item_id);
                $stmt->execute();
                $stmt->close();
                
                // Log transaction
                $stmt = $conn->prepare("INSERT INTO inventory_transactions 
                                       (item_id, transaction_type, quantity, serial_number, reference_type, reference_id, performed_by, remarks)
                                       VALUES (?, 'Out', ?, ?, 'Request', ?, ?, 'Item released to requester')");
                $stmt->bind_param("iisii", $item_id, $quantity_to_issue, $serial_number, $request_id, $_SESSION['user_id']);
                $stmt->execute();
                $stmt->close();
            } else {
                $all_released = false;
            }
        }
        
        // Update request status
        if ($all_released) {
            $stmt = $conn->prepare("UPDATE lab_requests SET status = 'Fulfilled' WHERE request_id = ?");
            $stmt->bind_param("i", $request_id);
            $stmt->execute();
            $stmt->close();
        }
        
        $conn->commit();
        
        logActivity($conn, $_SESSION['user_id'], 'Release Items', "Released items for request ID: $request_id");
        $_SESSION['success'] = 'Items released successfully!';
        header('Location: requests.php');
        exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = 'Failed to release items: ' . $e->getMessage();
    }
}

// Fetch request details
$stmt = $conn->prepare("SELECT lr.*, u.full_name as requester_name, u.email as requester_email
                       FROM lab_requests lr 
                       JOIN users u ON lr.requester_id = u.user_id 
                       WHERE lr.request_id = ? AND lr.department = ? AND lr.status = 'Approved by HOD'");
$stmt->bind_param("is", $request_id, $tech_department);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$request) {
    $_SESSION['error'] = 'Request not found or not ready for release.';
    header('Location: requests.php');
    exit();
}

// Fetch requested items with inventory info
$items = array();
$stmt = $conn->prepare("SELECT ri.*, ii.item_name, ii.item_code, ii.unit, ii.quantity as available_quantity,
                       ii.serial_number, ii.location, ii.category
                       FROM request_items ri 
                       JOIN inventory_items ii ON ri.item_id = ii.item_id 
                       WHERE ri.request_id = ?");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}
$stmt->close();

$page_title = 'Release Items';
require_once 'includes/header.php';
?>

<style>
.item-card {
    border-left: 4px solid #667eea;
    transition: all 0.3s;
}
.item-card:hover {
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.insufficient {
    border-left-color: #dc3545;
}
</style>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-box-open text-primary"></i> Release Items</h2>
        <p class="text-muted mb-0">Request Code: <strong><?php echo htmlspecialchars($request['request_code']); ?></strong></p>
    </div>
    <a href="requests.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back
    </a>
</div>

<!-- Request Information -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-primary text-white py-3">
        <h5 class="mb-0"><i class="fas fa-info-circle"></i> Request Information</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <strong>Requester:</strong>
                <p class="text-muted"><?php echo htmlspecialchars($request['requester_name']); ?></p>
            </div>
            <div class="col-md-3">
                <strong>Department:</strong>
                <p class="text-muted"><?php echo htmlspecialchars($request['department']); ?></p>
            </div>
            <div class="col-md-3">
                <strong>Required Date:</strong>
                <p class="text-muted"><?php echo date('M d, Y', strtotime($request['required_date'])); ?></p>
            </div>
            <div class="col-md-3">
                <strong>Request Type:</strong>
                <p class="text-muted"><?php echo htmlspecialchars($request['request_type']); ?></p>
            </div>
        </div>
        <div>
            <strong>Purpose:</strong>
            <p class="text-muted mb-0"><?php echo nl2br(htmlspecialchars($request['purpose'])); ?></p>
        </div>
    </div>
</div>

<!-- Release Form -->
<form method="POST" id="releaseForm">
    <input type="hidden" name="release_items" value="1">
    
    <!-- Expected Return Date -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row align-items-end">
                <div class="col-md-4">
                    <label class="form-label"><i class="fas fa-calendar"></i> Expected Return Date *</label>
                    <input type="date" class="form-control" name="expected_return_date" 
                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                </div>
                <div class="col-md-8">
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle"></i>
                        <strong>Note:</strong> Set the expected return date for all items. You can adjust quantities and serial numbers for each item below.
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Items to Release -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0"><i class="fas fa-boxes"></i> Items to Release</h5>
        </div>
        <div class="card-body">
            <?php foreach ($items as $index => $item): 
                $is_sufficient = $item['available_quantity'] >= $item['quantity_requested'];
            ?>
            <div class="card item-card mb-3 <?php echo !$is_sufficient ? 'insufficient' : ''; ?>">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <h6 class="text-primary mb-2"><?php echo htmlspecialchars($item['item_name']); ?></h6>
                            <p class="text-muted mb-1">
                                <strong>Code:</strong> <code><?php echo htmlspecialchars($item['item_code']); ?></code>
                            </p>
                            <p class="text-muted mb-1">
                                <strong>Category:</strong> <span class="badge bg-info"><?php echo htmlspecialchars($item['category']); ?></span>
                            </p>
                            <p class="text-muted mb-0">
                                <strong>Location:</strong> <?php echo htmlspecialchars($item['location']); ?>
                            </p>
                        </div>
                        <div class="col-md-8">
                            <div class="row">
                                <div class="col-md-4">
                                    <label class="form-label">Requested Quantity</label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo $item['quantity_requested']; ?> <?php echo htmlspecialchars($item['unit']); ?>" 
                                           readonly>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Available Quantity</label>
                                    <input type="text" class="form-control <?php echo !$is_sufficient ? 'is-invalid' : ''; ?>" 
                                           value="<?php echo $item['available_quantity']; ?> <?php echo htmlspecialchars($item['unit']); ?>" 
                                           readonly>
                                    <?php if (!$is_sufficient): ?>
                                    <div class="invalid-feedback">Insufficient stock!</div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Quantity to Issue *</label>
                                    <input type="number" class="form-control" 
                                           name="items[<?php echo $item['request_item_id']; ?>][quantity_issued]" 
                                           min="0" 
                                           max="<?php echo min($item['quantity_requested'], $item['available_quantity']); ?>"
                                           value="<?php echo min($item['quantity_requested'], $item['available_quantity']); ?>"
                                           required>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-12">
                                    <label class="form-label">Serial Number (Optional)</label>
                                    <input type="text" class="form-control" 
                                           name="items[<?php echo $item['request_item_id']; ?>][serial_number]" 
                                           placeholder="Enter serial number if applicable"
                                           value="<?php echo htmlspecialchars(isset($item['serial_number']) ? $item['serial_number'] : ''); ?>">
                                    <small class="text-muted">Enter the serial number of the specific item being issued</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Action Buttons -->
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between">
                <a href="requests.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="fas fa-check"></i> Release Items
                </button>
            </div>
        </div>
    </div>
</form>

<script>
// Form validation
document.getElementById('releaseForm').addEventListener('submit', function(e) {
    let hasItems = false;
    const inputs = document.querySelectorAll('input[name*="quantity_issued"]');
    
    inputs.forEach(input => {
        if (parseInt(input.value) > 0) {
            hasItems = true;
        }
    });
    
    if (!hasItems) {
        e.preventDefault();
        alert('Please specify at least one item to release!');
        return false;
    }
    
    if (!confirm('Are you sure you want to release these items? This will update the inventory.')) {
        e.preventDefault();
        return false;
    }
});
</script>

<?php 
closeDBConnection($conn);
require_once 'includes/footer.php'; 
?>
