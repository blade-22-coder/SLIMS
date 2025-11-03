<?php
$page_title = 'My Request Details';
require_once 'includes/header.php';

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];
$request_id = intval(isset($_GET['id']) ? $_GET['id'] : 0);

// Fetch request details
$stmt = $conn->prepare("SELECT lr.* FROM lab_requests lr 
                       WHERE lr.request_id = ? AND lr.requester_id = ?");
$stmt->bind_param("ii", $request_id, $user_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$request) {
    $_SESSION['error'] = 'Request not found or access denied.';
    header('Location: my_requests.php');
    exit();
}

// Fetch requested items
$items = array();
$stmt = $conn->prepare("SELECT ri.*, ii.item_name, ii.item_code, ii.unit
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
        <h2 class="mb-1"><i class="fas fa-file-alt text-primary"></i> My Request Details</h2>
        <p class="text-muted mb-0">Request ID: <?php echo htmlspecialchars($request['request_code']); ?></p>
    </div>
    <a href="my_requests.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to My Requests
    </a>
</div>

<div class="row">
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
                                <th>Quantity</th>
                                <th>Unit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($item['item_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                <td><?php echo $item['quantity_requested']; ?></td>
                                <td><?php echo htmlspecialchars($item['unit']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Request Status</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Current Status:</strong>
                    <p>
                        <span class="badge <?php echo getStatusBadgeClass($request['status']); ?> fs-6">
                            <?php echo htmlspecialchars($request['status']); ?>
                        </span>
                    </p>
                </div>
                
                <div class="mb-3">
                    <strong>Department:</strong>
                    <p class="text-muted"><?php echo htmlspecialchars($request['department']); ?></p>
                </div>
                
                <div class="mb-3">
                    <strong>Created:</strong>
                    <p class="text-muted"><?php echo formatDateTime($request['created_at']); ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
