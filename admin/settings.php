<?php
$page_title = 'System Settings';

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

// Handle logo upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_logo'])) {
    if (isset($_FILES['system_logo']) && $_FILES['system_logo']['error'] == 0) {
        $allowed_types = array('image/jpeg', 'image/jpg', 'image/png');
        $max_size = 2 * 1024 * 1024; // 2MB
        
        $file_type = $_FILES['system_logo']['type'];
        $file_size = $_FILES['system_logo']['size'];
        
        if (!in_array($file_type, $allowed_types)) {
            $_SESSION['error'] = 'Invalid file type. Only JPG and PNG are allowed.';
        } elseif ($file_size > $max_size) {
            $_SESSION['error'] = 'File size too large. Maximum 2MB allowed.';
        } else {
            $file_extension = pathinfo($_FILES['system_logo']['name'], PATHINFO_EXTENSION);
            $new_filename = 'system-logo-' . time() . '.' . $file_extension;
            $upload_path = '../uploads/logo/' . $new_filename;
            
            // Create directory if it doesn't exist
            if (!file_exists('../uploads/logo/')) {
                mkdir('../uploads/logo/', 0777, true);
            }
            
            // Get old logo filename to backup
            $old_logo_result = $conn->query("SELECT setting_value FROM system_settings WHERE setting_key = 'system_logo'");
            if ($old_logo_result && $old_logo_result->num_rows > 0) {
                $old_logo = $old_logo_result->fetch_assoc()['setting_value'];
                $old_logo_path = '../uploads/logo/' . $old_logo;
                // Backup old logo if it exists
                if (file_exists($old_logo_path) && $old_logo != 'bu-logo.png') {
                    rename($old_logo_path, '../uploads/logo/backup-' . time() . '-' . $old_logo);
                }
            }
            
            if (move_uploaded_file($_FILES['system_logo']['tmp_name'], $upload_path)) {
                // Save logo filename to database
                $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value, updated_by) VALUES ('system_logo', ?, ?) ON DUPLICATE KEY UPDATE setting_value = ?, updated_by = ?");
                $stmt->bind_param("sisi", $new_filename, $_SESSION['user_id'], $new_filename, $_SESSION['user_id']);
                $stmt->execute();
                $stmt->close();
                
                logActivity($conn, $_SESSION['user_id'], 'Update System Logo', 'System logo updated to: ' . $new_filename);
                $_SESSION['success'] = 'System logo updated successfully!';
            } else {
                $_SESSION['error'] = 'Failed to upload logo.';
            }
        }
    } else {
        $_SESSION['error'] = 'Please select a file to upload.';
    }
    header('Location: settings.php');
    exit();
}

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_settings'])) {
    // Save settings to database
    $settings = array(
        'smtp_host' => sanitizeInput(isset($_POST['smtp_host']) ? $_POST['smtp_host'] : ''),
        'smtp_port' => intval(isset($_POST['smtp_port']) ? $_POST['smtp_port'] : 587),
        'smtp_encryption' => sanitizeInput(isset($_POST['smtp_encryption']) ? $_POST['smtp_encryption'] : 'tls'),
        'smtp_username' => sanitizeInput(isset($_POST['smtp_username']) ? $_POST['smtp_username'] : ''),
        'smtp_password' => isset($_POST['smtp_password']) ? $_POST['smtp_password'] : '',
        'from_email' => sanitizeInput(isset($_POST['from_email']) ? $_POST['from_email'] : ''),
        'email_notifications' => isset($_POST['email_notifications']) ? '1' : '0',
        'low_stock_alerts' => isset($_POST['low_stock_alerts']) ? '1' : '0',
        'request_notifications' => isset($_POST['request_notifications']) ? '1' : '0',
        'maintenance_reminders' => isset($_POST['maintenance_reminders']) ? '1' : '0',
        'session_timeout' => intval(isset($_POST['session_timeout']) ? $_POST['session_timeout'] : 30),
        'password_min_length' => intval(isset($_POST['password_min_length']) ? $_POST['password_min_length'] : 6),
        'force_password_change' => isset($_POST['force_password_change']) ? '1' : '0',
        'enable_2fa' => isset($_POST['enable_2fa']) ? '1' : '0'
    );
    
    foreach ($settings as $key => $value) {
        $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = ?, updated_by = ?");
        $stmt->bind_param("ssisi", $key, $value, $_SESSION['user_id'], $value, $_SESSION['user_id']);
        $stmt->execute();
        $stmt->close();
    }
    
    $_SESSION['success'] = 'Settings updated successfully!';
    logActivity($conn, $_SESSION['user_id'], 'Update Settings', 'System settings updated');
    header('Location: settings.php');
    exit();
}

// Fetch current settings from database (AFTER POST processing)
$current_settings = array();
$result = $conn->query("SELECT setting_key, setting_value FROM system_settings");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $current_settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Helper function to get setting value
function getSetting($key, $default = '') {
    global $current_settings;
    return isset($current_settings[$key]) ? $current_settings[$key] : $default;
}

// NOW include header after all processing
require_once 'includes/header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-cog text-primary"></i> System Settings</h2>
        <p class="text-muted mb-0">Configure system preferences and options</p>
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

<!-- Settings Form -->
<div class="row">
    <div class="col-lg-8">
        <!-- System Logo -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-image"></i> System Logo</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 text-center">
                        <img src="<?php echo BASE_URL . getSystemLogo($conn); ?>" alt="Current Logo" 
                             class="img-fluid mb-3" style="max-height: 150px;">
                        <p class="text-muted small">Current Logo</p>
                    </div>
                    <div class="col-md-8">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="system_logo" class="form-label">Upload New Logo</label>
                                <input type="file" class="form-control" name="system_logo" 
                                       accept="image/jpeg,image/jpg,image/png" required>
                                <small class="text-muted">JPG or PNG (Max 2MB). Recommended size: 200x200px</small>
                            </div>
                            <button type="submit" name="upload_logo" class="btn btn-primary">
                                <i class="fas fa-upload"></i> Upload Logo
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Settings Form (Separate from Logo Upload) -->
        <form method="POST" action="">
            
            <!-- General Settings -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-sliders-h"></i> General Settings</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="site_name" class="form-label">System Name</label>
                        <input type="text" class="form-control" id="site_name" name="site_name" 
                               value="<?php echo SITE_NAME; ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label for="institution" class="form-label">Institution</label>
                        <input type="text" class="form-control" id="institution" name="institution" 
                               value="<?php echo INSTITUTION; ?>" readonly>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="faculty" class="form-label">Faculty</label>
                            <input type="text" class="form-control" id="faculty" name="faculty" 
                                   value="<?php echo FACULTY; ?>" readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="campus" class="form-label">Campus</label>
                            <input type="text" class="form-control" id="campus" name="campus" 
                                   value="<?php echo CAMPUS; ?>" readonly>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Email Settings -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-envelope"></i> Email Settings</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="smtp_host" class="form-label">SMTP Host</label>
                        <input type="text" class="form-control" id="smtp_host" name="smtp_host" 
                               value="<?php echo htmlspecialchars(getSetting('smtp_host')); ?>" 
                               placeholder="smtp.gmail.com">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="smtp_port" class="form-label">SMTP Port</label>
                            <input type="number" class="form-control" id="smtp_port" name="smtp_port" 
                                   value="<?php echo getSetting('smtp_port', '587'); ?>" 
                                   placeholder="587">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="smtp_encryption" class="form-label">Encryption</label>
                            <select class="form-select" id="smtp_encryption" name="smtp_encryption">
                                <option value="tls" <?php echo getSetting('smtp_encryption', 'tls') == 'tls' ? 'selected' : ''; ?>>TLS</option>
                                <option value="ssl" <?php echo getSetting('smtp_encryption') == 'ssl' ? 'selected' : ''; ?>>SSL</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="smtp_username" class="form-label">SMTP Username</label>
                        <input type="email" class="form-control" id="smtp_username" name="smtp_username" 
                               value="<?php echo htmlspecialchars(getSetting('smtp_username')); ?>" 
                               placeholder="your-email@gmail.com">
                    </div>
                    <div class="mb-3">
                        <label for="smtp_password" class="form-label">SMTP Password</label>
                        <input type="password" class="form-control" id="smtp_password" name="smtp_password" 
                               placeholder="••••••••">
                    </div>
                    <div class="mb-3">
                        <label for="from_email" class="form-label">From Email</label>
                        <input type="email" class="form-control" id="from_email" name="from_email" 
                               value="<?php echo htmlspecialchars(getSetting('from_email')); ?>" 
                               placeholder="noreply@busitema.ac.ug">
                    </div>
                </div>
            </div>
            
            <!-- Notification Settings -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-bell"></i> Notification Settings</h5>
                </div>
                <div class="card-body">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="email_notifications" 
                               name="email_notifications" <?php echo getSetting('email_notifications', '1') == '1' ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="email_notifications">
                            Enable Email Notifications
                        </label>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="low_stock_alerts" 
                               name="low_stock_alerts" <?php echo getSetting('low_stock_alerts', '1') == '1' ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="low_stock_alerts">
                            Low Stock Alerts
                        </label>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="request_notifications" 
                               name="request_notifications" <?php echo getSetting('request_notifications', '1') == '1' ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="request_notifications">
                            Request Status Notifications
                        </label>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="maintenance_reminders" 
                               name="maintenance_reminders" <?php echo getSetting('maintenance_reminders', '1') == '1' ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="maintenance_reminders">
                            Maintenance Reminders
                        </label>
                    </div>
                </div>
            </div>
            
            <!-- Security Settings -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="fas fa-shield-alt"></i> Security Settings</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="session_timeout" class="form-label">Session Timeout (minutes)</label>
                        <input type="number" class="form-control" id="session_timeout" 
                               name="session_timeout" value="<?php echo getSetting('session_timeout', '30'); ?>" min="5" max="120">
                        <small class="text-muted">Users will be logged out after this period of inactivity</small>
                    </div>
                    <div class="mb-3">
                        <label for="password_min_length" class="form-label">Minimum Password Length</label>
                        <input type="number" class="form-control" id="password_min_length" 
                               name="password_min_length" value="<?php echo getSetting('password_min_length', '6'); ?>" min="6" max="20">
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="force_password_change" 
                               name="force_password_change" <?php echo getSetting('force_password_change', '0') == '1' ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="force_password_change">
                            Force Password Change on First Login
                        </label>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="enable_2fa" 
                               name="enable_2fa" <?php echo getSetting('enable_2fa', '0') == '1' ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="enable_2fa">
                            Enable Two-Factor Authentication
                        </label>
                    </div>
                </div>
            </div>
            
            <!-- Save Button -->
            <div class="text-end mb-4">
                <button type="submit" name="update_settings" class="btn btn-primary btn-lg">
                    <i class="fas fa-save"></i> Save Settings
                </button>
            </div>
        </form>
    </div>
    
    <!-- System Information -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> System Information</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>System Version:</strong><br>
                    <span class="text-muted">SLIMS v1.0.0</span>
                </div>
                <div class="mb-3">
                    <strong>PHP Version:</strong><br>
                    <span class="text-muted"><?php echo phpversion(); ?></span>
                </div>
                <div class="mb-3">
                    <strong>Database:</strong><br>
                    <span class="text-muted">MySQL <?php echo $conn->server_info; ?></span>
                </div>
                <div class="mb-3">
                    <strong>Server:</strong><br>
                    <span class="text-muted"><?php echo $_SERVER['SERVER_SOFTWARE']; ?></span>
                </div>
                <div class="mb-3">
                    <strong>Installation Date:</strong><br>
                    <span class="text-muted">October 2025</span>
                </div>
            </div>
        </div>
        
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-database"></i> Database Statistics</h5>
            </div>
            <div class="card-body">
                <?php
                $tables = array('users', 'inventory_items', 'lab_requests', 'maintenance_records', 'activity_logs');
                foreach ($tables as $table) {
                    $result = $conn->query("SELECT COUNT(*) as count FROM $table");
                    $count = $result->fetch_assoc()['count'];
                    echo "<div class='mb-2'>";
                    echo "<strong>" . ucwords(str_replace('_', ' ', $table)) . ":</strong> ";
                    echo "<span class='badge bg-primary'>$count</span>";
                    echo "</div>";
                }
                ?>
            </div>
        </div>
    </div>
</div>

<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>
