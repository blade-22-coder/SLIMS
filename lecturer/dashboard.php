<?php
$page_title = 'Dashboard';
require_once 'includes/header.php';

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get statistics
$my_requests = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE requester_id = $user_id")->fetch_assoc()['count'];
$pending = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE requester_id = $user_id AND status = 'Pending'")->fetch_assoc()['count'];
$approved = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE requester_id = $user_id AND status LIKE '%Approved%'")->fetch_assoc()['count'];
$completed = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE requester_id = $user_id AND status = 'Completed'")->fetch_assoc()['count'];

// Recent requests
$recent_requests = array();
$result = $conn->query("SELECT * FROM lab_requests WHERE requester_id = $user_id ORDER BY created_at DESC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $recent_requests[] = $row;
}
?>

<div class="mb-4">
    <h2 class="mb-1">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h2>
    <p class="text-muted">Lecturer - <?php echo htmlspecialchars($_SESSION['department']); ?></p>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card stat-card" style="background: linear-gradient(135deg, #667eea, #764ba2);">
            <i class="fas fa-clipboard-list stat-icon"></i>
            <div class="stat-label">My Requests</div>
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

<!-- Recent Requests -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-clipboard-list"></i> Recent Requests</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Request ID</th>
                        <th>Date</th>
                        <th>Purpose</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_requests as $request): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($request['request_code']); ?></strong></td>
                        <td><?php echo formatDate($request['request_date']); ?></td>
                        <td><?php echo htmlspecialchars($request['purpose']); ?></td>
                        <td>
                            <span class="badge <?php echo getStatusBadgeClass($request['status']); ?>">
                                <?php echo htmlspecialchars($request['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
