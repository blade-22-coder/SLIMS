<?php
$page_title = 'Request Details';
require_once 'includes/header.php';

$conn = getDBConnection();
$request_id = intval(isset($_GET['id']) ? $_GET['id'] : 0);

// Fetch request details
$stmt = $conn->prepare("SELECT lr.*, u.full_name as requester_name, u.email as requester_email, 
                       u.phone as requester_phone, u.department as req_dept
                       FROM lab_requests lr 
                       JOIN users u ON lr.requester_id = u.user_id 
                       WHERE lr.request_id = ?");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$request) {
    $_SESSION['error'] = 'Request not found.';
    header('Location: requests.php');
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
        <h2 class="mb-1"><i class="fas fa-clipboard-list text-primary"></i> Request Details</h2>
        <p class="text-muted mb-0">Request Code: <strong><?php echo htmlspecialchars($request['request_code']); ?></strong></p>
    </div>
    <a href="requests.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to Requests
    </a>
</div>

<div class="row">
    <div class="col-lg-8">
        <!-- Request Information -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Request Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Request Code:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars($request['request_code']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Request Type:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars($request['request_type']); ?></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Request Date:</strong>
                        <p class="text-muted"><?php echo formatDate($request['request_date']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Required Date:</strong>
                        <p class="text-muted"><?php echo formatDate($request['required_date']); ?></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Department:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars($request['department']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Status:</strong>
                        <p>
                            <span class="badge <?php echo getStatusBadgeClass($request['status']); ?>">
                                <?php echo htmlspecialchars($request['status']); ?>
                            </span>
                        </p>
                    </div>
                </div>
                
                <div class="mb-3">
                    <strong>Purpose:</strong>
                    <p class="text-muted"><?php echo htmlspecialchars($request['purpose']); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Requested Items -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-list"></i> Requested Items</h5>
            </div>
            <div class="card-body">
                <?php if (empty($items)): ?>
                <p class="text-muted text-center py-3">No items in this request</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Item Code</th>
                                <th>Item Name</th>
                                <th>Quantity Requested</th>
                                <th>Unit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['item_code']); ?></td>
                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                <td><strong><?php echo $item['quantity_requested']; ?></strong></td>
                                <td><?php echo htmlspecialchars($item['unit']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Approval Information -->
        <?php if ($request['technician_remarks'] || $request['hod_remarks']): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-comments"></i> Approval Information</h5>
            </div>
            <div class="card-body">
                <?php if ($request['technician_remarks']): ?>
                <div class="mb-3">
                    <strong>Technician Remarks:</strong>
                    <p class="text-muted"><?php echo htmlspecialchars($request['technician_remarks']); ?></p>
                    <?php if ($request['technician_approval_date']): ?>
                    <small class="text-muted">Approved on: <?php echo formatDateTime($request['technician_approval_date']); ?></small>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <?php if ($request['hod_remarks']): ?>
                <div class="mb-3">
                    <strong>HOD Remarks:</strong>
                    <p class="text-muted"><?php echo htmlspecialchars($request['hod_remarks']); ?></p>
                    <?php if ($request['hod_approval_date']): ?>
                    <small class="text-muted">Approved on: <?php echo formatDateTime($request['hod_approval_date']); ?></small>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="col-lg-4">
        <!-- Requester Information -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-user"></i> Requester Information</h5>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <strong>Name:</strong>
                    <p class="text-muted"><?php echo htmlspecialchars($request['requester_name']); ?></p>
                </div>
                <div class="mb-2">
                    <strong>Email:</strong>
                    <p class="text-muted"><?php echo htmlspecialchars($request['requester_email']); ?></p>
                </div>
                <div class="mb-2">
                    <strong>Phone:</strong>
                    <p class="text-muted"><?php echo htmlspecialchars(isset($request['requester_phone']) ? $request['requester_phone'] : 'N/A'); ?></p>
                </div>
                <div class="mb-2">
                    <strong>Department:</strong>
                    <p class="text-muted"><?php echo htmlspecialchars($request['req_dept']); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Actions -->
        <?php if ($request['status'] == 'Pending' || $request['status'] == 'Approved by Technician'): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-cog"></i> Actions</h5>
            </div>
            <div class="card-body">
                <button type="button" class="btn btn-success w-100 mb-2" 
                        onclick="approveRequest(<?php echo $request_id; ?>)">
                    <i class="fas fa-check"></i> Approve Request
                </button>
                <button type="button" class="btn btn-danger w-100" 
                        onclick="rejectRequest(<?php echo $request_id; ?>)">
                    <i class="fas fa-times"></i> Reject Request
                </button>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Action Modal -->
<div class="modal fade" id="actionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="requests.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="actionModalTitle">Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="request_id" id="actionRequestId" value="<?php echo $request_id; ?>">
                    <input type="hidden" name="action" id="actionType">
                    
                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks</label>
                        <textarea class="form-control" name="remarks" id="remarks" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="actionSubmitBtn">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function approveRequest(requestId) {
    $('#actionModalTitle').text('Approve Request');
    $('#actionRequestId').val(requestId);
    $('#actionType').val('approve');
    $('#actionSubmitBtn').removeClass('btn-danger').addClass('btn-success').text('Approve');
    $('#actionModal').modal('show');
}

function rejectRequest(requestId) {
    $('#actionModalTitle').text('Reject Request');
    $('#actionRequestId').val(requestId);
    $('#actionType').val('reject');
    $('#actionSubmitBtn').removeClass('btn-success').addClass('btn-danger').text('Reject');
    $('#actionModal').modal('show');
}
</script>

<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>
