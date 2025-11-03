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

closeDBConnection($conn);

if (!$user) {
    echo '<div class="alert alert-danger">User not found.</div>';
    exit();
}
?>

<form method="POST" action="update_user.php" id="editUserForm">
    <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
    
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="edit_full_name" class="form-label">Full Name *</label>
            <input type="text" class="form-control" name="full_name" 
                   value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
        </div>
        <div class="col-md-6 mb-3">
            <label for="edit_username" class="form-label">Username *</label>
            <input type="text" class="form-control" name="username" 
                   value="<?php echo htmlspecialchars($user['username']); ?>" required>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="edit_email" class="form-label">Email *</label>
            <input type="email" class="form-control" name="email" 
                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
        </div>
        <div class="col-md-6 mb-3">
            <label for="edit_phone" class="form-label">Phone</label>
            <input type="tel" class="form-control" name="phone" 
                   value="<?php echo htmlspecialchars(isset($user['phone']) ? $user['phone'] : ''); ?>">
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="edit_role" class="form-label">Role *</label>
            <select class="form-select" name="role" required>
                <option value="">Select Role</option>
                <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Administrator</option>
                <option value="hod" <?php echo $user['role'] == 'hod' ? 'selected' : ''; ?>>Head of Department</option>
                <option value="technician" <?php echo $user['role'] == 'technician' ? 'selected' : ''; ?>>Lab Technician</option>
                <option value="lecturer" <?php echo $user['role'] == 'lecturer' ? 'selected' : ''; ?>>Lecturer</option>
            </select>
        </div>
        <div class="col-md-6 mb-3">
            <label for="edit_department" class="form-label">Department *</label>
            <select class="form-select" name="department" required>
                <option value="">Select Department</option>
                <option value="Biology" <?php echo $user['department'] == 'Biology' ? 'selected' : ''; ?>>Biology</option>
                <option value="Chemistry" <?php echo $user['department'] == 'Chemistry' ? 'selected' : ''; ?>>Chemistry</option>
                <option value="Agriculture" <?php echo $user['department'] == 'Agriculture' ? 'selected' : ''; ?>>Agriculture</option>
                <option value="Physics" <?php echo $user['department'] == 'Physics' ? 'selected' : ''; ?>>Physics</option>
                <option value="General" <?php echo $user['department'] == 'General' ? 'selected' : ''; ?>>General</option>
            </select>
        </div>
    </div>
    
    <div class="mb-3">
        <label for="edit_status" class="form-label">Status *</label>
        <select class="form-select" name="status" required>
            <option value="active" <?php echo $user['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="inactive" <?php echo $user['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
        </select>
    </div>
    
    <div class="mb-3">
        <label for="edit_password" class="form-label">New Password (leave blank to keep current)</label>
        <input type="password" class="form-control" name="password" minlength="6">
        <small class="text-muted">Minimum 6 characters. Leave blank if you don't want to change the password.</small>
    </div>
    
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" name="update_user" class="btn btn-primary">
            <i class="fas fa-save"></i> Update User
        </button>
    </div>
</form>

<script>
$('#editUserForm').on('submit', function(e) {
    e.preventDefault();
    
    $.ajax({
        url: 'update_user.php',
        type: 'POST',
        data: $(this).serialize(),
        success: function(response) {
            if (response.success) {
                alert('User updated successfully!');
                $('#editUserModal').modal('hide');
                location.reload();
            } else {
                alert('Error: ' + response.message);
            }
        },
        error: function() {
            alert('Failed to update user.');
        }
    });
});
</script>
