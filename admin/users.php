<?php
$page_title = 'User Management';

// Start session and load config BEFORE any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Require admin role
requireLogin();
requireRole(array('admin'));

$conn = getDBConnection();

// Handle user actions BEFORE including header
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_user'])) {
        $username = sanitizeInput($_POST['username']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $full_name = sanitizeInput($_POST['full_name']);
        $email = sanitizeInput($_POST['email']);
        $phone = sanitizeInput($_POST['phone']);
        $role = sanitizeInput($_POST['role']);
        $department = sanitizeInput($_POST['department']);
        
        $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, phone, role, department) 
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $username, $password, $full_name, $email, $phone, $role, $department);
        
        if ($stmt->execute()) {
            $new_user_id = $conn->insert_id;
            
            // Notify the new user
            createNotification($conn, $new_user_id, 
                'Welcome to SLIMS', 
                "Your account has been created. Username: $username. Please change your password after first login.", 
                'info', null);
            
            logActivity($conn, $_SESSION['user_id'], 'Add User', "Added new user: $username");
            $_SESSION['success'] = 'User added successfully!';
        } else {
            $_SESSION['error'] = 'Failed to add user. Username or email may already exist.';
        }
        $stmt->close();
        header('Location: users.php');
        exit();
    }
    
    if (isset($_POST['toggle_status'])) {
        $user_id = intval($_POST['user_id']);
        $new_status = $_POST['new_status'];
        
        $stmt = $conn->prepare("UPDATE users SET status = ? WHERE user_id = ?");
        $stmt->bind_param("si", $new_status, $user_id);
        $stmt->execute();
        $stmt->close();
        
        logActivity($conn, $_SESSION['user_id'], 'Update User Status', "Changed user ID $user_id status to $new_status");
        $_SESSION['success'] = 'User status updated!';
        header('Location: users.php');
        exit();
    }
    
    if (isset($_POST['delete_user'])) {
        $user_id = intval($_POST['user_id']);
        
        // Don't allow deleting own account
        if ($user_id != $_SESSION['user_id']) {
            // Get user data before moving to trash
            $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $user_data = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            if ($user_data) {
                // Store in trash
                $item_data_json = json_encode($user_data);
                $stmt = $conn->prepare("INSERT INTO trash (item_type, item_id, item_data, deleted_by, reason) 
                                       VALUES ('user', ?, ?, ?, 'Moved to trash by admin')");
                $stmt->bind_param("isi", $user_id, $item_data_json, $_SESSION['user_id']);
                $stmt->execute();
                $stmt->close();
                
                // Soft delete - mark as deleted
                $stmt = $conn->prepare("UPDATE users SET deleted_at = NOW() WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                
                if ($stmt->execute()) {
                    logActivity($conn, $_SESSION['user_id'], 'Move User to Trash', "Moved user to trash: {$user_data['full_name']} (ID: $user_id)");
                    $_SESSION['success'] = 'User moved to trash successfully!';
                } else {
                    $_SESSION['error'] = 'Failed to move user to trash.';
                }
                $stmt->close();
            }
        } else {
            $_SESSION['error'] = 'You cannot delete your own account!';
        }
        
        header('Location: users.php');
        exit();
    }
}

// Fetch all users (no pagination)
$users = array();
$result = $conn->query("SELECT * FROM users WHERE deleted_at IS NULL ORDER BY created_at DESC");
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

// NOW include header after all POST processing
require_once 'includes/header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-users text-primary"></i> User Management</h2>
        <p class="text-muted mb-0">Manage system users and access control</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="fas fa-user-plus"></i> Add New User
    </button>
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

<!-- Users Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <div class="row align-items-center">
            <div class="col-md-4">
                <select id="roleFilter" class="form-select form-select-sm">
                    <option value="">All Roles</option>
                    <option value="admin">Admin</option>
                    <option value="hod">HOD</option>
                    <option value="technician">Technician</option>
                    <option value="lecturer">Lecturer</option>
                </select>
            </div>
            <div class="col-md-4">
                <select id="departmentFilterUsers" class="form-select form-select-sm">
                    <option value="">All Departments</option>
                    <option value="Biology">Biology</option>
                    <option value="Chemistry">Chemistry</option>
                    <option value="Agriculture">Agriculture</option>
                    <option value="Physics">Physics</option>
                    <option value="General">General</option>
                </select>
            </div>
            <div class="col-md-4">
                <select id="statusFilterUsers" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="usersTable">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo $user['user_id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars(isset($user['phone']) ? $user['phone'] : 'N/A'); ?></td>
                        <td>
                            <span class="badge bg-info">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($user['department']); ?></td>
                        <td>
                            <?php if ($user['status'] == 'active'): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo formatDate($user['created_at']); ?></td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-primary" 
                                        onclick="viewUser(<?php echo $user['user_id']; ?>)" 
                                        title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-outline-info" 
                                        onclick="editUser(<?php echo $user['user_id']; ?>)" 
                                        title="Edit User">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                    <input type="hidden" name="new_status" 
                                           value="<?php echo $user['status'] == 'active' ? 'inactive' : 'active'; ?>">
                                    <button type="submit" name="toggle_status" 
                                            class="btn btn-outline-<?php echo $user['status'] == 'active' ? 'warning' : 'success'; ?>"
                                            title="<?php echo $user['status'] == 'active' ? 'Deactivate' : 'Activate'; ?>"
                                            onclick="return confirm('Are you sure you want to change this user\'s status?')">
                                        <i class="fas fa-<?php echo $user['status'] == 'active' ? 'ban' : 'check'; ?>"></i>
                                    </button>
                                </form>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                    <button type="submit" name="delete_user" 
                                            class="btn btn-outline-danger"
                                            title="Move to Trash"
                                            onclick="return confirm('Move this user to trash?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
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

<!-- View User Details Modal -->
<div class="modal fade" id="viewUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user"></i> User Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="userDetailsContent">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus"></i> Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="username" class="form-label">Username *</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Password *</label>
                            <input type="password" class="form-control" name="password" minlength="6" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="full_name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" name="full_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email *</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="tel" class="form-control" name="phone" placeholder="+256...">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="role" class="form-label">Role *</label>
                            <select class="form-select" name="role" required>
                                <option value="">Select Role</option>
                                <option value="admin">Administrator</option>
                                <option value="hod">Head of Department</option>
                                <option value="technician">Lab Technician</option>
                                <option value="lecturer">Lecturer</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="department" class="form-label">Department *</label>
                        <select class="form-select" name="department" required>
                            <option value="">Select Department</option>
                            <option value="Biology">Biology</option>
                            <option value="Chemistry">Chemistry</option>
                            <option value="Agriculture">Agriculture</option>
                            <option value="Physics">Physics</option>
                            <option value="General">General</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_user" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-edit"></i> Edit User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="editUserContent">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function viewUser(userId) {
    // Show modal
    $('#viewUserModal').modal('show');
    
    // Load user details via AJAX
    $.ajax({
        url: 'get_user_details.php',
        type: 'GET',
        data: { id: userId },
        success: function(response) {
            $('#userDetailsContent').html(response);
        },
        error: function() {
            $('#userDetailsContent').html('<div class="alert alert-danger">Failed to load user details.</div>');
        }
    });
}

function editUser(userId) {
    // Show modal
    $('#editUserModal').modal('show');
    
    // Load edit form via AJAX
    $.ajax({
        url: 'get_user_edit_form.php',
        type: 'GET',
        data: { id: userId },
        success: function(response) {
            $('#editUserContent').html(response);
        },
        error: function() {
            $('#editUserContent').html('<div class="alert alert-danger">Failed to load user data.</div>');
        }
    });
}

// Initialize DataTable
$(document).ready(function() {
    var table = $('#usersTable').DataTable({
        "pageLength": 10,
        "order": [[0, 'desc']],
        "language": {
            "search": "Search:",
            "lengthMenu": "Show _MENU_ entries",
            "info": "Showing _START_ to _END_ of _TOTAL_ users",
            "paginate": {
                "first": "First",
                "last": "Last",
                "next": "Next",
                "previous": "Previous"
            }
        }
    });
    
    // Role filter
    $('#roleFilter').on('change', function() {
        var val = $(this).val();
        table.column(5).search(val, false, false).draw();
    });
    
    // Department filter
    $('#departmentFilterUsers').on('change', function() {
        var val = $(this).val();
        table.column(6).search(val ? '^' + val + '$' : '', true, false).draw();
    });
    
    // Status filter
    $('#statusFilterUsers').on('change', function() {
        var val = $(this).val();
        table.column(7).search(val, false, false).draw();
    });
});

</script>

<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>
