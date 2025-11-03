<?php
$page_title = 'My Requests';
require_once 'includes/header.php';

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Fetch technician's own requests
$requests = array();
$query = "SELECT lr.* FROM lab_requests lr 
          WHERE lr.requester_id = $user_id
          ORDER BY lr.created_at DESC";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $requests[] = $row;
}

// Get statistics
$my_requests = count($requests);
$pending = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE requester_id = $user_id AND status = 'Pending'")->fetch_assoc()['count'];
$approved = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE requester_id = $user_id AND status LIKE '%Approved%'")->fetch_assoc()['count'];
$completed = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE requester_id = $user_id AND status = 'Completed'")->fetch_assoc()['count'];
?>

<!-- Display Messages -->
<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-clipboard-list text-primary"></i> My Requests</h2>
        <p class="text-muted mb-0">Requests submitted to HOD</p>
    </div>
    <a href="new_request.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> New Request
    </a>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #667eea, #764ba2);">
            <i class="fas fa-clipboard-list stat-icon"></i>
            <div class="stat-label">Total Requests</div>
            <div class="stat-value"><?php echo $my_requests; ?></div>
        </div>
    </div>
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
</div>

<!-- Requests Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-list"></i> All My Requests</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="requestsTable">
                <thead>
                    <tr>
                        <th>Request ID</th>
                        <th>Date</th>
                        <th>Purpose</th>
                        <th>Course Unit</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $request): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($request['request_code']); ?></strong></td>
                        <td><?php echo formatDate($request['request_date']); ?></td>
                        <td><?php echo htmlspecialchars($request['purpose']); ?></td>
                        <td><?php echo htmlspecialchars($request['course_unit']); ?></td>
                        <td>
                            <span class="badge <?php echo getStatusBadgeClass($request['status']); ?>">
                                <?php echo htmlspecialchars($request['status']); ?>
                            </span>
                        </td>
                        <td>
                            <a href="my_request_details.php?id=<?php echo $request['request_id']; ?>" class="btn btn-sm btn-info" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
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
        order: [[1, 'desc']],
        pageLength: 25
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
