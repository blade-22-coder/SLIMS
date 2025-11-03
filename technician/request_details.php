<?php
$page_title = 'Request Details';
require_once 'includes/header.php';

$conn = getDBConnection();
$tech_department = $_SESSION['department'];
$request_id = intval(isset($_GET['id']) ? $_GET['id'] : 0);

// Fetch request details
$stmt = $conn->prepare("SELECT lr.*, u.full_name as requester_name, u.email as requester_email, 
                       u.phone as requester_phone
                       FROM lab_requests lr 
                       JOIN users u ON lr.requester_id = u.user_id 
                       WHERE lr.request_id = ? AND lr.department = ?");
$stmt->bind_param("is", $request_id, $tech_department);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$request) {
    $_SESSION['error'] = 'Request not found or access denied.';
    header('Location: requests.php');
    exit();
}

// Fetch requested items
$items = array();
$stmt = $conn->prepare("SELECT ri.*, ii.item_name, ii.item_code, ii.unit, ii.quantity as available_quantity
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
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-file-alt text-primary"></i> Request Details</h2>
        <p class="text-muted mb-0">Request ID: <?php echo htmlspecialchars($request['request_code']); ?></p>
    </div>
    <a href="requests.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to Requests
    </a>
</div>

<div class="row">
    <!-- Request Information -->
    <div class="col-md-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Request Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <strong>Request Date:</strong>
                        <p class="text-muted"><?php echo formatDate($request['request_date']); ?></p>
                    </div>
                    <div class="col-md-4">
                        <strong>Required Date:</strong>
                        <p class="text-muted"><?php echo formatDate($request['required_date']); ?></p>
                    </div>
                    <div class="col-md-4">
                        <strong>Request Type:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars($request['request_type']); ?></p>
                    </div>
                </div>
                
                <div class="mb-3">
                    <strong>Purpose / Details:</strong>
                    <p class="text-muted" style="white-space: pre-line;"><?php echo htmlspecialchars($request['purpose']); ?></p>
                </div>
                
                <div class="mb-3">
                    <strong>Status:</strong>
                    <p>
                        <span class="badge <?php echo getStatusBadgeClass($request['status']); ?> fs-6">
                            <?php echo htmlspecialchars($request['status']); ?>
                        </span>
                    </p>
                </div>
                
                <?php if (!empty($request['technician_remarks'])): ?>
                <div class="alert alert-info">
                    <strong><i class="fas fa-comment"></i> Technician Remarks:</strong>
                    <p class="mb-0"><?php echo htmlspecialchars($request['technician_remarks']); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($request['hod_remarks'])): ?>
                <div class="alert alert-success">
                    <strong><i class="fas fa-comment"></i> HOD Remarks:</strong>
                    <p class="mb-0"><?php echo htmlspecialchars($request['hod_remarks']); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Requested Items -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-boxes"></i> Requested Items</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Item Code</th>
                                <th>Item Name</th>
                                <th>Requested Qty</th>
                                <th>Available Qty</th>
                                <th>Unit</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($item['item_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                <td><?php echo $item['quantity_requested']; ?></td>
                                <td><?php echo $item['available_quantity']; ?></td>
                                <td><?php echo htmlspecialchars($item['unit']); ?></td>
                                <td>
                                    <?php if ($item['quantity_requested'] <= $item['available_quantity']): ?>
                                        <span class="badge bg-success">Available</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Insufficient</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Requester Information -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-user"></i> Requester Information</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Name:</strong>
                    <p class="text-muted"><?php echo htmlspecialchars($request['requester_name']); ?></p>
                </div>
                <div class="mb-3">
                    <strong>Email:</strong>
                    <p class="text-muted"><?php echo htmlspecialchars($request['requester_email']); ?></p>
                </div>
                <div class="mb-3">
                    <strong>Phone:</strong>
                    <p class="text-muted"><?php echo htmlspecialchars(isset($request['requester_phone']) ? $request['requester_phone'] : 'N/A'); ?></p>
                </div>
                <div class="mb-3">
                    <strong>Department:</strong>
                    <p class="text-muted"><?php echo htmlspecialchars($request['department']); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Actions -->
        <?php if ($request['status'] == 'Pending'): ?>
        <div class="card border-0 shadow-sm mt-3">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-tasks"></i> Actions</h5>
            </div>
            <div class="card-body">
                <button class="btn btn-success w-100 mb-2" onclick="approveRequest()">
                    <i class="fas fa-check"></i> Approve Request
                </button>
                <button class="btn btn-danger w-100" onclick="rejectRequest()">
                    <i class="fas fa-times"></i> Reject Request
                </button>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function approveRequest() {
    const remarks = prompt('Enter approval remarks (optional):');
    if (remarks !== null) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'requests.php';
        form.innerHTML = `
            <input type="hidden" name="action" value="approve">
            <input type="hidden" name="request_id" value="<?php echo $request_id; ?>">
            <input type="hidden" name="remarks" value="${remarks}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function rejectRequest() {
    const remarks = prompt('Enter rejection reason:');
    if (remarks && remarks.trim() !== '') {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'requests.php';
        form.innerHTML = `
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="request_id" value="<?php echo $request_id; ?>">
            <input type="hidden" name="remarks" value="${remarks}">
        `;
        document.body.appendChild(form);
        form.submit();
    } else {
        alert('Rejection reason is required!');
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
