<?php
$page_title = 'My Requests';
require_once 'includes/header.php';

$conn = getDBConnection();
$lecturer_id = $_SESSION['user_id'];

// Handle request cancellation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancel_request'])) {
    $request_id = intval($_POST['request_id']);
    
    // Check if request belongs to this lecturer and is still pending
    $check = $conn->query("SELECT status FROM lab_requests WHERE request_id = $request_id AND requester_id = $lecturer_id");
    if ($check && $check->num_rows > 0) {
        $req = $check->fetch_assoc();
        if ($req['status'] == 'Pending') {
            $stmt = $conn->prepare("UPDATE lab_requests SET status = 'Cancelled' WHERE request_id = ?");
            $stmt->bind_param("i", $request_id);
            
            if ($stmt->execute()) {
                logActivity($conn, $_SESSION['user_id'], 'Cancel Request', "Cancelled request ID: $request_id");
                $_SESSION['success'] = 'Request cancelled successfully!';
            }
            $stmt->close();
        } else {
            $_SESSION['error'] = 'Only pending requests can be cancelled.';
        }
    }
    
    header('Location: requests.php');
    exit();
}

// Fetch lecturer's requests
$requests = array();
$query = "SELECT lr.*, 
          (SELECT COUNT(*) FROM request_items WHERE request_id = lr.request_id) as item_count,
          lr.required_date as lab_session_date
          FROM lab_requests lr 
          WHERE lr.requester_id = $lecturer_id
          ORDER BY lr.created_at DESC";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $requests[] = $row;
}

// Get statistics
$pending = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE status = 'Pending' AND requester_id = $lecturer_id")->fetch_assoc()['count'];
$approved = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE status LIKE '%Approved%' AND requester_id = $lecturer_id")->fetch_assoc()['count'];
$completed = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE status = 'Completed' AND requester_id = $lecturer_id")->fetch_assoc()['count'];
$rejected = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE status IN ('Rejected', 'Cancelled') AND requester_id = $lecturer_id")->fetch_assoc()['count'];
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
        <h2 class="mb-1"><i class="fas fa-clipboard-list text-primary"></i> My Lab Requests</h2>
        <p class="text-muted mb-0">View and manage your laboratory equipment requests</p>
    </div>
    <a href="new_request.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> New Request
    </a>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #fbc531, #e58e26);">
            <i class="fas fa-clock stat-icon"></i>
            <div class="stat-label">Pending</div>
            <div class="stat-value"><?php echo $pending; ?></div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
            <i class="fas fa-check-circle stat-icon"></i>
            <div class="stat-label">Approved</div>
            <div class="stat-value"><?php echo $approved; ?></div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
            <i class="fas fa-check-double stat-icon"></i>
            <div class="stat-label">Completed</div>
            <div class="stat-value"><?php echo $completed; ?></div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #ee5a6f, #f29263);">
            <i class="fas fa-times-circle stat-icon"></i>
            <div class="stat-label">Rejected</div>
            <div class="stat-value"><?php echo $rejected; ?></div>
        </div>
    </div>
</div>

<!-- Requests Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-list"></i> All My Requests</h5>
    </div>
    <div class="card-body">
        <?php if (empty($requests)): ?>
            <div class="text-center py-5">
                <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No Requests Yet</h5>
                <p class="text-muted">You haven't submitted any lab requests yet.</p>
                <a href="new_request.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Create Your First Request
                </a>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover" id="requestsTable">
                <thead>
                    <tr>
                        <th>Request Code</th>
                        <th>Request Date</th>
                        <th>Lab Session</th>
                        <th>Course Unit</th>
                        <th>Items</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $request): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($request['request_code']); ?></strong></td>
                        <td><?php echo date('M d, Y', strtotime($request['request_date'])); ?></td>
                        <td><?php echo date('M d, Y', strtotime($request['required_date'])); ?></td>
                        <td>
                            <?php 
                            // Extract course unit from purpose field
                            if (preg_match('/Course Unit:\s*([^\n]+)/', $request['purpose'], $matches)) {
                                echo htmlspecialchars($matches[1]);
                            } else {
                                echo htmlspecialchars(substr($request['purpose'], 0, 20)) . '...';
                            }
                            ?>
                        </td>
                        <td><span class="badge bg-info"><?php echo $request['item_count']; ?> items</span></td>
                        <td>
                            <span class="badge <?php echo getStatusBadgeClass($request['status']); ?>">
                                <?php echo htmlspecialchars($request['status']); ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-info" onclick="viewRequest(<?php echo $request['request_id']; ?>)" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <?php if ($request['status'] == 'Pending'): ?>
                                <button class="btn btn-sm btn-danger" onclick="cancelRequest(<?php echo $request['request_id']; ?>)" title="Cancel Request">
                                    <i class="fas fa-times"></i>
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Request Details Modal -->
<div class="modal fade" id="requestModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Request Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="requestDetails">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    <?php if (!empty($requests)): ?>
    $('#requestsTable').DataTable({
        order: [[1, 'desc']],
        pageLength: 25
    });
    <?php endif; ?>
});

function viewRequest(requestId) {
    $('#requestModal').modal('show');
    $('#requestDetails').html('<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>');
    
    fetch('<?php echo BASE_URL; ?>api/get_request_details.php?id=' + requestId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let html = `
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Request Code:</strong> ${data.request.request_code}
                        </div>
                        <div class="col-md-6">
                            <strong>Status:</strong> <span class="badge ${getStatusClass(data.request.status)}">${data.request.status}</span>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Request Date:</strong> ${data.request.request_date}
                        </div>
                        <div class="col-md-6">
                            <strong>Lab Session Date:</strong> ${data.request.lab_session_date}
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Course Unit:</strong> ${data.request.course_unit}
                        </div>
                        <div class="col-md-3">
                            <strong>Class Size:</strong> ${data.request.class_size}
                        </div>
                        <div class="col-md-3">
                            <strong>Duration:</strong> ${data.request.duration}
                        </div>
                    </div>
                    <div class="mb-3">
                        <strong>Purpose:</strong><br>
                        ${data.request.purpose}
                    </div>
                    ${data.request.special_requirements ? `<div class="mb-3"><strong>Special Requirements:</strong><br>${data.request.special_requirements}</div>` : ''}
                    <hr>
                    <h6>Requested Items:</h6>
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Quantity Requested</th>
                                <th>Quantity Issued</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                `;
                
                data.items.forEach(item => {
                    html += `
                        <tr>
                            <td>${item.item_name}</td>
                            <td>${item.quantity_requested}</td>
                            <td>${item.quantity_issued || 'Pending'}</td>
                            <td>${item.is_returned ? '<span class="badge bg-success">Returned</span>' : '<span class="badge bg-warning">Not Returned</span>'}</td>
                        </tr>
                    `;
                });
                
                html += '</tbody></table>';
                
                if (data.request.technician_remarks) {
                    html += `<div class="alert alert-info"><strong>Technician Remarks:</strong><br>${data.request.technician_remarks}</div>`;
                }
                
                $('#requestDetails').html(html);
            } else {
                $('#requestDetails').html('<div class="alert alert-danger">Failed to load request details.</div>');
            }
        })
        .catch(error => {
            $('#requestDetails').html('<div class="alert alert-danger">Error loading request details.</div>');
        });
}

function cancelRequest(requestId) {
    if (confirm('Are you sure you want to cancel this request?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="cancel_request" value="1">
            <input type="hidden" name="request_id" value="${requestId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function getStatusClass(status) {
    const statusMap = {
        'Pending': 'bg-warning',
        'Approved by HOD': 'bg-info',
        'Approved by Technician': 'bg-primary',
        'Completed': 'bg-success',
        'Rejected': 'bg-danger',
        'Cancelled': 'bg-secondary'
    };
    return statusMap[status] || 'bg-secondary';
}
</script>

<?php require_once 'includes/footer.php'; ?>
