<?php
$page_title = 'Process Requests';
require_once 'includes/header.php';

$conn = getDBConnection();
$tech_department = $_SESSION['department'];

// Handle request approval
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $request_id = intval($_POST['request_id']);
    $remarks = sanitizeInput(isset($_POST['remarks']) ? $_POST['remarks'] : '');
    
    if ($action == 'approve') {
        $stmt = $conn->prepare("UPDATE lab_requests SET status = 'Approved by Technician', 
                                technician_remarks = ?, approved_by_technician = ?, 
                                technician_approval_date = NOW() WHERE request_id = ?");
        $stmt->bind_param("sii", $remarks, $_SESSION['user_id'], $request_id);
        
        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'Approve Request', "Technician approved request ID: $request_id");
            $_SESSION['success'] = 'Request approved successfully!';
        }
        $stmt->close();
    } elseif ($action == 'reject') {
        $stmt = $conn->prepare("UPDATE lab_requests SET status = 'Rejected', 
                                technician_remarks = ?, approved_by_technician = ?, 
                                technician_approval_date = NOW() WHERE request_id = ?");
        $stmt->bind_param("sii", $remarks, $_SESSION['user_id'], $request_id);
        
        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'Reject Request', "Technician rejected request ID: $request_id");
            $_SESSION['error'] = 'Request rejected.';
        }
        $stmt->close();
    }
    
    header('Location: requests.php');
    exit();
}

// Fetch department requests
$requests = array();
$query = "SELECT lr.*, u.full_name as requester_name 
          FROM lab_requests lr 
          JOIN users u ON lr.requester_id = u.user_id 
          WHERE lr.department = '$tech_department'
          ORDER BY lr.created_at DESC";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $requests[] = $row;
}

// Get statistics
$pending = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE status = 'Pending' AND department = '$tech_department'")->fetch_assoc()['count'];
$approved = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE status LIKE '%Approved%' AND department = '$tech_department'")->fetch_assoc()['count'];
$completed = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE status = 'Completed' AND department = '$tech_department'")->fetch_assoc()['count'];
?>

<!-- Display Messages -->
<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-clipboard-list text-primary"></i> Process Requests</h2>
        <p class="text-muted mb-0">Review and approve laboratory requests</p>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #fbc531, #e58e26);">
            <i class="fas fa-clock stat-icon"></i>
            <div class="stat-label">Pending Requests</div>
            <div class="stat-value"><?php echo $pending; ?></div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
            <i class="fas fa-check-circle stat-icon"></i>
            <div class="stat-label">Approved Requests</div>
            <div class="stat-value"><?php echo $approved; ?></div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
            <i class="fas fa-check-double stat-icon"></i>
            <div class="stat-label">Completed</div>
            <div class="stat-value"><?php echo $completed; ?></div>
        </div>
    </div>
</div>

<!-- Requests Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-list"></i> All Requests</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="requestsTable">
                <thead>
                    <tr>
                        <th>Request ID</th>
                        <th>Requester</th>
                        <th>Request Date</th>
                        <th>Purpose</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $request): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($request['request_code']); ?></strong></td>
                        <td><?php echo htmlspecialchars($request['requester_name']); ?></td>
                        <td><?php echo formatDate($request['request_date']); ?></td>
                        <td><?php echo htmlspecialchars($request['purpose']); ?></td>
                        <td>
                            <span class="badge <?php echo getStatusBadgeClass($request['status']); ?>">
                                <?php echo htmlspecialchars($request['status']); ?>
                            </span>
                        </td>
                        <td>
                            <a href="request_details.php?id=<?php echo $request['request_id']; ?>" class="btn btn-sm btn-info" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                            <?php if ($request['status'] == 'Pending'): ?>
                                <button class="btn btn-sm btn-success" onclick="approveRequest(<?php echo $request['request_id']; ?>)" title="Approve">
                                    <i class="fas fa-check"></i>
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="rejectRequest(<?php echo $request['request_id']; ?>)" title="Reject">
                                    <i class="fas fa-times"></i>
                                </button>
                            <?php elseif ($request['status'] == 'Approved by HOD'): ?>
                                <a href="release_items.php?id=<?php echo $request['request_id']; ?>" class="btn btn-sm btn-primary" title="Release Items">
                                    <i class="fas fa-box-open"></i> Release
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#requestsTable').DataTable({
        order: [[2, 'desc']],
        pageLength: 25
    });
});

function approveRequest(requestId) {
    const remarks = prompt('Enter approval remarks (optional):');
    if (remarks !== null) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="approve">
            <input type="hidden" name="request_id" value="${requestId}">
            <input type="hidden" name="remarks" value="${remarks}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function rejectRequest(requestId) {
    const remarks = prompt('Enter rejection reason:');
    if (remarks && remarks.trim() !== '') {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="request_id" value="${requestId}">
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
