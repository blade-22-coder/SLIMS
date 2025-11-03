<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Require admin role
requireLogin();
requireRole(array('admin'));

$conn = getDBConnection();
$user_id = intval(isset($_GET['id']) ? $_GET['id'] : 0);

// Fetch user details
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    echo '<div class="alert alert-danger">User not found.</div>';
    exit();
}

// Get user activity count
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM activity_logs WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$activity_count = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Get last login
$stmt = $conn->prepare("SELECT created_at FROM activity_logs WHERE user_id = ? AND action = 'Login' ORDER BY created_at DESC LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$last_login_result = $stmt->get_result()->fetch_assoc();
$last_login = $last_login_result ? $last_login_result['created_at'] : 'Never';
$stmt->close();

closeDBConnection($conn);
?>

<div class="row">
    <div class="col-md-4 text-center">
        <?php if (!empty($user['profile_picture']) && file_exists('../' . $user['profile_picture'])): ?>
            <img src="<?php echo BASE_URL . htmlspecialchars($user['profile_picture']); ?>" 
                 alt="Profile Picture" 
                 class="rounded-circle mb-3" 
                 style="width: 150px; height: 150px; object-fit: cover; border: 4px solid #667eea;">
        <?php else: ?>
            <div class="bg-primary bg-opacity-10 rounded-circle d-inline-flex p-4 mb-3">
                <i class="fas fa-user fa-4x text-primary"></i>
            </div>
        <?php endif; ?>
        
        <h5><?php echo htmlspecialchars($user['full_name']); ?></h5>
        <p class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></p>
        
        <span class="badge bg-<?php echo $user['status'] == 'active' ? 'success' : 'secondary'; ?> mb-2">
            <?php echo ucfirst($user['status']); ?>
        </span>
    </div>
    
    <div class="col-md-8">
        <h6 class="border-bottom pb-2 mb-3">Personal Information</h6>
        
        <div class="row mb-2">
            <div class="col-sm-4"><strong>Full Name:</strong></div>
            <div class="col-sm-8"><?php echo htmlspecialchars($user['full_name']); ?></div>
        </div>
        
        <div class="row mb-2">
            <div class="col-sm-4"><strong>Username:</strong></div>
            <div class="col-sm-8"><?php echo htmlspecialchars($user['username']); ?></div>
        </div>
        
        <div class="row mb-2">
            <div class="col-sm-4"><strong>Email:</strong></div>
            <div class="col-sm-8"><?php echo htmlspecialchars($user['email']); ?></div>
        </div>
        
        <div class="row mb-2">
            <div class="col-sm-4"><strong>Phone:</strong></div>
            <div class="col-sm-8"><?php echo htmlspecialchars(isset($user['phone']) ? $user['phone'] : 'Not provided'); ?></div>
        </div>
        
        <h6 class="border-bottom pb-2 mb-3 mt-4">Role & Department</h6>
        
        <div class="row mb-2">
            <div class="col-sm-4"><strong>Role:</strong></div>
            <div class="col-sm-8">
                <span class="badge bg-info"><?php echo ucfirst($user['role']); ?></span>
            </div>
        </div>
        
        <div class="row mb-2">
            <div class="col-sm-4"><strong>Department:</strong></div>
            <div class="col-sm-8"><?php echo htmlspecialchars($user['department']); ?></div>
        </div>
        
        <div class="row mb-2">
            <div class="col-sm-4"><strong>Status:</strong></div>
            <div class="col-sm-8">
                <span class="badge bg-<?php echo $user['status'] == 'active' ? 'success' : 'secondary'; ?>">
                    <?php echo ucfirst($user['status']); ?>
                </span>
            </div>
        </div>
        
        <h6 class="border-bottom pb-2 mb-3 mt-4">Activity Information</h6>
        
        <div class="row mb-2">
            <div class="col-sm-4"><strong>Total Activities:</strong></div>
            <div class="col-sm-8"><?php echo $activity_count; ?> actions</div>
        </div>
        
        <div class="row mb-2">
            <div class="col-sm-4"><strong>Last Login:</strong></div>
            <div class="col-sm-8"><?php echo $last_login != 'Never' ? formatDateTime($last_login) : 'Never'; ?></div>
        </div>
        
        <div class="row mb-2">
            <div class="col-sm-4"><strong>Account Created:</strong></div>
            <div class="col-sm-8"><?php echo formatDateTime($user['created_at']); ?></div>
        </div>
        
        <div class="row mb-2">
            <div class="col-sm-4"><strong>Last Updated:</strong></div>
            <div class="col-sm-8"><?php echo formatDateTime($user['updated_at']); ?></div>
        </div>
    </div>
</div>
