<?php
$page_title = 'Request Management';
require_once 'includes/header.php';

$conn = getDBConnection();

// Handle request actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $request_id = intval($_POST['request_id']);
    $remarks = sanitizeInput(isset($_POST['remarks']) ? $_POST['remarks'] : '');
    
    if ($action == 'approve') {
        // Get request details
        $req_result = $conn->query("SELECT lr.*, u.full_name as requester_name FROM lab_requests lr JOIN users u ON lr.requester_id = u.user_id WHERE lr.request_id = $request_id");
        $request_data = $req_result->fetch_assoc();
        
        $stmt = $conn->prepare("UPDATE lab_requests SET status = 'Approved by HOD', 
                                hod_remarks = ?, approved_by_hod = ?, 
                                hod_approval_date = NOW() WHERE request_id = ?");
        $stmt->bind_param("sii", $remarks, $_SESSION['user_id'], $request_id);
        $stmt->execute();
        $stmt->close();
        
        // Notify requester
        if ($request_data) {
            createNotification($conn, $request_data['requester_id'], 
                'Request Approved', 
                "Your request ({$request_data['request_code']}) has been approved by admin. Remarks: $remarks", 
                'success', $request_id);
        }
        
        logActivity($conn, $_SESSION['user_id'], 'Approve Request', "Admin approved request ID: $request_id");
        $_SESSION['success'] = 'Request approved successfully!';
        
    } elseif ($action == 'reject') {
        // Get request details
        $req_result = $conn->query("SELECT lr.*, u.full_name as requester_name FROM lab_requests lr JOIN users u ON lr.requester_id = u.user_id WHERE lr.request_id = $request_id");
        $request_data = $req_result->fetch_assoc();
        
        $stmt = $conn->prepare("UPDATE lab_requests SET status = 'Rejected', 
                                hod_remarks = ? WHERE request_id = ?");
        $stmt->bind_param("si", $remarks, $request_id);
        $stmt->execute();
        $stmt->close();
        
        // Notify requester
        if ($request_data) {
            createNotification($conn, $request_data['requester_id'], 
                'Request Rejected', 
                "Your request ({$request_data['request_code']}) has been rejected. Remarks: $remarks", 
                'danger', $request_id);
        }
        
        logActivity($conn, $_SESSION['user_id'], 'Reject Request', "Admin rejected request ID: $request_id");
        $_SESSION['error'] = 'Request rejected.';
    }
    
    header('Location: requests.php');
    exit();
}

// Fetch all requests (DataTables will handle pagination)
$requests = array();
$query = "SELECT lr.*, u.full_name as requester_name, u.department
          FROM lab_requests lr 
          JOIN users u ON lr.requester_id = u.user_id 
          ORDER BY lr.created_at DESC";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $requests[] = $row;
}

// Get statistics (all requests, not just current page)
$total_requests_count = $conn->query("SELECT COUNT(*) as count FROM lab_requests")->fetch_assoc()['count'];
$pending = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE status = 'Pending'")->fetch_assoc()['count'];
$approved = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE status IN ('Approved by HOD', 'Completed')")->fetch_assoc()['count'];
$rejected = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE status = 'Rejected'")->fetch_assoc()['count'];
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-clipboard-list text-primary"></i> Request Management</h2>
        <p class="text-muted mb-0">Manage and track laboratory resource requests</p>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white;">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div class="stat-value"><?php echo $total_requests_count; ?></div>
            <div class="stat-label">Total Requests</div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #fa709a, #fee140); color: white;">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-value"><?php echo $pending; ?></div>
            <div class="stat-label">Pending</div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe); color: white;">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-value"><?php echo $approved; ?></div>
            <div class="stat-label">Approved</div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c); color: white;">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="stat-value"><?php echo $rejected; ?></div>
            <div class="stat-label">Rejected</div>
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

<!-- Requests Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Request Code</th>
                        <th>Requester</th>
                        <th>Department</th>
                        <th>Type</th>
                        <th>Purpose</th>
                        <th>Request Date</th>
                        <th>Required Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $request): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($request['request_code']); ?></strong></td>
                        <td><?php echo htmlspecialchars($request['requester_name']); ?></td>
                        <td><?php echo htmlspecialchars($request['department']); ?></td>
                        <td><?php echo htmlspecialchars($request['request_type']); ?></td>
                        <td><?php echo substr(htmlspecialchars($request['purpose']), 0, 50) . '...'; ?></td>
                        <td><?php echo formatDate($request['request_date']); ?></td>
                        <td><?php echo formatDate($request['required_date']); ?></td>
                        <td>
                            <span class="badge <?php echo getStatusBadgeClass($request['status']); ?>">
                                <?php echo htmlspecialchars($request['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-primary" 
                                        onclick="viewRequest(<?php echo $request['request_id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                
                                <?php if ($request['status'] == 'Pending' || $request['status'] == 'Approved by Technician'): ?>
                                <button type="button" class="btn btn-outline-success" 
                                        onclick="approveRequest(<?php echo $request['request_id']; ?>)">
                                    <i class="fas fa-check"></i>
                                </button>
                                <button type="button" class="btn btn-outline-danger" 
                                        onclick="rejectRequest(<?php echo $request['request_id']; ?>)">
                                    <i class="fas fa-times"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Action Modal -->
<div class="modal fade" id="actionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title" id="actionModalTitle">Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="request_id" id="actionRequestId">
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
function viewRequest(requestId) {
    window.location.href = 'request_details.php?id=' + requestId;
}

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
