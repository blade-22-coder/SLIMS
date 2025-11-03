<?php
$page_title = 'New Request to HOD';
require_once 'includes/header.php';

$conn = getDBConnection();
$tech_department = $_SESSION['department'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_request'])) {
    $request_code = generateCode('REQ');
    $request_date = $_POST['request_date'];
    $required_date = $_POST['lab_session_date'];
    $request_type = 'Equipment'; // Default to Equipment
    
    // Combine all information into purpose field
    $course_unit = sanitizeInput($_POST['course_unit']);
    $class_size = intval($_POST['class_size']);
    $duration = sanitizeInput($_POST['duration']);
    $base_purpose = sanitizeInput($_POST['purpose']);
    $special_requirements = sanitizeInput($_POST['special_requirements']);
    
    // Build comprehensive purpose text
    $purpose = "Course Unit: $course_unit\n";
    $purpose .= "Class Size: $class_size students\n";
    $purpose .= "Duration: $duration\n\n";
    $purpose .= "Purpose:\n$base_purpose";
    if (!empty($special_requirements)) {
        $purpose .= "\n\nSpecial Requirements:\n$special_requirements";
    }
    
    $stmt = $conn->prepare("INSERT INTO lab_requests (request_code, requester_id, department, request_type, request_date, required_date, purpose, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')");
    
    if ($stmt === false) {
        $_SESSION['error'] = 'Database error: ' . $conn->error;
        header('Location: new_request.php');
        exit();
    }
    
    $stmt->bind_param("sisssss", $request_code, $_SESSION['user_id'], $tech_department, $request_type, $request_date, $required_date, $purpose);
    
    if ($stmt->execute()) {
        $request_id = $stmt->insert_id;
        
        // Insert requested items
        if (isset($_POST['items']) && is_array($_POST['items'])) {
            foreach ($_POST['items'] as $item) {
                if (!empty($item['item_id']) && !empty($item['quantity'])) {
                    $item_id = intval($item['item_id']);
                    $quantity = intval($item['quantity']);
                    
                    $stmt2 = $conn->prepare("INSERT INTO request_items (request_id, item_id, quantity_requested) VALUES (?, ?, ?)");
                    $stmt2->bind_param("iii", $request_id, $item_id, $quantity);
                    $stmt2->execute();
                    $stmt2->close();
                }
            }
        }
        
        logActivity($conn, $_SESSION['user_id'], 'Submit Lab Request', "Technician submitted request: $request_code");
        $_SESSION['success'] = 'Request submitted to HOD successfully!';
        header('Location: my_requests.php');
        exit();
    } else {
        $_SESSION['error'] = 'Failed to submit request.';
    }
    $stmt->close();
}

// Fetch available items for the department
$items = array();
$result = $conn->query("SELECT item_id, item_name, item_code, quantity, unit FROM inventory_items WHERE deleted_at IS NULL AND department = '$tech_department' AND quantity > 0 ORDER BY item_name ASC");
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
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
        <h2 class="mb-1"><i class="fas fa-plus-circle text-primary"></i> New Request to HOD</h2>
        <p class="text-muted mb-0">Submit equipment/supply request to Head of Department</p>
    </div>
    <a href="my_requests.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to My Requests
    </a>
</div>

<!-- Request Form -->
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" id="requestForm">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Request Date *</label>
                    <input type="date" class="form-control" name="request_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Lab Session Date *</label>
                    <input type="date" class="form-control" name="lab_session_date" required>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Course Unit *</label>
                    <input type="text" class="form-control" name="course_unit" placeholder="e.g., BIO 101" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Class Size *</label>
                    <input type="number" class="form-control" name="class_size" min="1" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Duration *</label>
                    <input type="text" class="form-control" name="duration" placeholder="e.g., 2 hours" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Purpose of Request *</label>
                <textarea class="form-control" name="purpose" rows="3" placeholder="Describe the purpose..." required></textarea>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Special Requirements</label>
                <textarea class="form-control" name="special_requirements" rows="2" placeholder="Any special requirements..."></textarea>
            </div>
            
            <hr class="my-4">
            
            <h5 class="mb-3"><i class="fas fa-boxes"></i> Requested Items</h5>
            
            <div id="itemsContainer">
                <div class="row item-row mb-2">
                    <div class="col-md-8">
                        <label class="form-label">Item</label>
                        <select class="form-select" name="items[0][item_id]">
                            <option value="">Select Item</option>
                            <?php foreach ($items as $item): ?>
                                <option value="<?php echo $item['item_id']; ?>">
                                    <?php echo htmlspecialchars($item['item_name'] . ' (' . $item['item_code'] . ') - Available: ' . $item['quantity'] . ' ' . $item['unit']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Quantity</label>
                        <input type="number" class="form-control" name="items[0][quantity]" min="1" placeholder="Qty">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">&nbsp;</label>
                        <button type="button" class="btn btn-danger w-100" onclick="removeItem(this)" disabled>
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <button type="button" class="btn btn-outline-primary mb-4" onclick="addItem()">
                <i class="fas fa-plus"></i> Add Another Item
            </button>
            
            <div class="text-end">
                <a href="my_requests.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" name="submit_request" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i> Submit Request
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let itemCount = 1;

function addItem() {
    const container = document.getElementById('itemsContainer');
    const newRow = document.createElement('div');
    newRow.className = 'row item-row mb-2';
    newRow.innerHTML = `
        <div class="col-md-8">
            <select class="form-select" name="items[${itemCount}][item_id]">
                <option value="">Select Item</option>
                <?php foreach ($items as $item): ?>
                    <option value="<?php echo $item['item_id']; ?>">
                        <?php echo htmlspecialchars($item['item_name'] . ' (' . $item['item_code'] . ') - Available: ' . $item['quantity'] . ' ' . $item['unit']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <input type="number" class="form-control" name="items[${itemCount}][quantity]" min="1" placeholder="Qty">
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-danger w-100" onclick="removeItem(this)">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    `;
    container.appendChild(newRow);
    itemCount++;
}

function removeItem(button) {
    button.closest('.item-row').remove();
}
</script>

<?php require_once 'includes/footer.php'; ?>
