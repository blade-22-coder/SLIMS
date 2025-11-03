<?php
$page_title = 'My Profile';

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
$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_picture'])) {
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
        $allowed_types = array('image/jpeg', 'image/jpg', 'image/png', 'image/gif');
        $max_size = 5 * 1024 * 1024; // 5MB
        
        $file_type = $_FILES['profile_picture']['type'];
        $file_size = $_FILES['profile_picture']['size'];
        
        if (!in_array($file_type, $allowed_types)) {
            $error = 'Invalid file type. Only JPG, PNG, and GIF are allowed.';
        } elseif ($file_size > $max_size) {
            $error = 'File size too large. Maximum 5MB allowed.';
        } else {
            // Create directory if it doesn't exist
            $upload_dir = '../uploads/profile_pictures/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
            $new_filename = 'user_' . $user_id . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                // Delete old profile picture if exists
                $stmt = $conn->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $old_pic = $stmt->get_result()->fetch_assoc()['profile_picture'];
                $stmt->close();
                
                if ($old_pic && file_exists('../' . $old_pic)) {
                    unlink('../' . $old_pic);
                }
                
                // Update database
                $db_path = 'uploads/profile_pictures/' . $new_filename;
                $stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE user_id = ?");
                $stmt->bind_param("si", $db_path, $user_id);
                
                if ($stmt->execute()) {
                    $_SESSION['profile_picture'] = $db_path;
                    logActivity($conn, $user_id, 'Update Profile Picture', 'User uploaded new profile picture');
                    $success = 'Profile picture updated successfully!';
                    // Refresh page to update profile picture in header
                    header('Location: profile.php?success=picture_updated');
                    exit();
                } else {
                    $error = 'Failed to update profile picture in database.';
                }
                $stmt->close();
            } else {
                $error = 'Failed to upload file.';
            }
        }
    } else {
        $error = 'Please select a file to upload.';
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = sanitizeInput($_POST['full_name']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    
    $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE user_id = ?");
    $stmt->bind_param("sssi", $full_name, $email, $phone, $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['full_name'] = $full_name;
        $_SESSION['email'] = $email;
        logActivity($conn, $user_id, 'Update Profile', 'User updated profile information');
        $success = 'Profile updated successfully!';
        header('Location: profile.php?success=profile_updated');
        exit();
    } else {
        $error = 'Failed to update profile.';
    }
    $stmt->close();
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($new_password !== $confirm_password) {
        $error = 'New passwords do not match.';
    } else {
        $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        
        if (password_verify($current_password, $user['password'])) {
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $stmt->bind_param("si", $new_password_hash, $user_id);
            
            if ($stmt->execute()) {
                logActivity($conn, $user_id, 'Change Password', 'User changed password');
                $success = 'Password changed successfully!';
                header('Location: profile.php?success=password_changed');
                exit();
            } else {
                $error = 'Failed to change password.';
            }
            $stmt->close();
        } else {
            $error = 'Current password is incorrect.';
        }
    }
}

// Fetch user data
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Check for success messages from redirects
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'picture_updated':
            $success = 'Profile picture updated successfully!';
            break;
        case 'profile_updated':
            $success = 'Profile updated successfully!';
            break;
        case 'password_changed':
            $success = 'Password changed successfully!';
            break;
    }
}

// NOW include header after all POST processing
require_once 'includes/header.php';
?>

<!-- Alert Messages -->
<?php if (!empty($success)): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (!empty($error)): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-4">
        <!-- Profile Card -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body text-center">
                <div class="mb-3">
                    <?php if (!empty($user['profile_picture']) && file_exists('../' . $user['profile_picture'])): ?>
                        <img src="<?php echo BASE_URL . htmlspecialchars($user['profile_picture']); ?>" 
                             alt="Profile Picture" 
                             class="rounded-circle" 
                             style="width: 150px; height: 150px; object-fit: cover; border: 4px solid #667eea;">
                    <?php else: ?>
                        <div class="bg-primary bg-opacity-10 rounded-circle d-inline-flex p-4">
                            <i class="fas fa-user fa-4x text-primary"></i>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Upload Profile Picture Form -->
                <form method="POST" action="" enctype="multipart/form-data" class="mb-3">
                    <input type="file" 
                           class="form-control form-control-sm mb-2" 
                           name="profile_picture" 
                           accept="image/jpeg,image/jpg,image/png,image/gif" 
                           required>
                    <button type="submit" name="upload_picture" class="btn btn-sm btn-primary">
                        <i class="fas fa-upload"></i> Upload Picture
                    </button>
                    <small class="d-block text-muted mt-1">JPG, PNG, GIF (Max 5MB)</small>
                </form>
                
                <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                <p class="text-muted mb-1">
                    <i class="fas fa-user-shield"></i> <?php echo ucfirst($user['role']); ?>
                </p>
                <p class="text-muted mb-3">
                    <i class="fas fa-building"></i> <?php echo htmlspecialchars($user['department']); ?>
                </p>
                <hr>
                <div class="text-start">
                    <p class="mb-2">
                        <i class="fas fa-envelope text-muted"></i>
                        <small><?php echo htmlspecialchars($user['email']); ?></small>
                    </p>
                    <p class="mb-2">
                        <i class="fas fa-phone text-muted"></i>
                        <small><?php echo htmlspecialchars(isset($user['phone']) ? $user['phone'] : 'Not provided'); ?></small>
                    </p>
                    <p class="mb-0">
                        <i class="fas fa-calendar text-muted"></i>
                        <small>Joined <?php echo formatDate($user['created_at']); ?></small>
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-8">
        <!-- Update Profile Form -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-user-edit text-primary"></i> Update Profile</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="full_name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                   value="<?php echo htmlspecialchars($user['full_name']); ?>" 
                                   required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" 
                                   required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars(isset($user['phone']) ? $user['phone'] : ''); ?>" 
                                   placeholder="+256...">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" 
                                   value="<?php echo htmlspecialchars($user['username']); ?>" 
                                   disabled>
                            <small class="text-muted">Username cannot be changed</small>
                        </div>
                    </div>
                    <div class="text-end">
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Change Password Form -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-key text-warning"></i> Change Password</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input type="password" class="form-control" id="current_password" 
                               name="current_password" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" 
                                   name="new_password" 
                                   minlength="6" required>
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" 
                                   name="confirm_password" 
                                   minlength="6" required>
                        </div>
                    </div>
                    <div class="text-end">
                        <button type="submit" name="change_password" class="btn btn-warning">
                            <i class="fas fa-key"></i> Change Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>
