<?php
// General Configuration for SLIMS
// Busitema University - Faculty of Science and Education - Nagongera Campus

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Site Configuration
define('SITE_NAME', 'SLIMS - Busitema University');
define('SITE_TITLE', 'Science Laboratory Inventory Management System');
define('INSTITUTION', 'Busitema University');
define('FACULTY', 'Faculty of Science and Education');
define('CAMPUS', 'Nagongera Campus');
define('LOGO_PATH', 'uploads/logo/bu-logo.png');

// Base URL Configuration
define('BASE_URL', 'http://localhost/SLIMS/');

// File Upload Configuration
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB
$ALLOWED_EXTENSIONS = array('jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx');

// Pagination
define('RECORDS_PER_PAGE', 10);

// Date Format
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');
define('DISPLAY_DATE_FORMAT', 'd M Y');
define('DISPLAY_DATETIME_FORMAT', 'd M Y h:i A');

// System Settings
define('LOW_STOCK_THRESHOLD', 10);
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds

// Currency Settings
define('CURRENCY_CODE', 'UGX');
define('CURRENCY_SYMBOL', 'UGX');
define('CURRENCY_NAME', 'Uganda Shillings');

// Departments
$DEPARTMENTS = array('Biology', 'Chemistry', 'Agriculture', 'Physics');

// User Roles
$USER_ROLES = array('admin', 'hod', 'lecturer', 'technician');

// Request Status
$REQUEST_STATUS = array(
    'Pending',
    'Approved by Technician',
    'Approved by HOD',
    'Rejected',
    'Completed',
    'Cancelled'
);

// Item Categories
$ITEM_CATEGORIES = array('Equipment', 'Chemicals', 'Glassware', 'Consumables', 'Other');

// Condition Status
$CONDITION_STATUS = array('Good', 'Fair', 'Poor', 'Damaged');

// Include database configuration
require_once __DIR__ . '/database.php';

// Helper Functions
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}

function hasRole($roles) {
    if (!is_array($roles)) {
        $roles = [$roles];
    }
    return isset($_SESSION['role']) && in_array($_SESSION['role'], $roles);
}

function requireRole($roles) {
    requireLogin();
    if (!hasRole($roles)) {
        $_SESSION['error'] = 'Access denied. You do not have permission to access this page.';
        header('Location: ' . BASE_URL . 'dashboard.php');
        exit();
    }
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function formatDate($date, $format = DISPLAY_DATE_FORMAT) {
    if (empty($date) || $date == '0000-00-00') return 'N/A';
    return date($format, strtotime($date));
}

function formatDateTime($datetime, $format = DISPLAY_DATETIME_FORMAT) {
    if (empty($datetime) || $datetime == '0000-00-00 00:00:00') return 'N/A';
    return date($format, strtotime($datetime));
}

function generateCode($prefix) {
    return $prefix . '-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

function logActivity($conn, $user_id, $action, $description = '', $ip_address = '') {
    if (empty($ip_address)) {
        $ip_address = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    }
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $action, $description, $ip_address);
    $stmt->execute();
    $stmt->close();
}

// Notification functions moved to config/notifications.php
// Include that file when you need notification functionality

function getLowStockItems($conn, $department = null) {
    $sql = "SELECT COUNT(*) as count FROM inventory_items WHERE quantity <= minimum_quantity";
    if ($department && $department != 'General') {
        $sql .= " AND department = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $department);
    } else {
        $stmt = $conn->prepare($sql);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row['count'];
}

function getDashboardStats($conn, $role, $department = null) {
    $stats = [];
    
    if ($role == 'admin') {
        // Total users
        $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'");
        $stats['total_users'] = $result->fetch_assoc()['count'];
        
        // Total items
        $result = $conn->query("SELECT COUNT(*) as count FROM inventory_items");
        $stats['total_items'] = $result->fetch_assoc()['count'];
        
        // Pending requests
        $result = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE status = 'Pending'");
        $stats['pending_requests'] = $result->fetch_assoc()['count'];
        
        // Low stock items
        $result = $conn->query("SELECT COUNT(*) as count FROM inventory_items WHERE quantity <= minimum_quantity");
        $stats['low_stock'] = $result->fetch_assoc()['count'];
        
    } else if ($role == 'hod' || $role == 'technician') {
        // Department items
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM inventory_items WHERE department = ?");
        $stmt->bind_param("s", $department);
        $stmt->execute();
        $stats['department_items'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();
        
        // Pending requests
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM lab_requests WHERE department = ? AND status = 'Pending'");
        $stmt->bind_param("s", $department);
        $stmt->execute();
        $stats['pending_requests'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();
        
        // Low stock
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM inventory_items WHERE department = ? AND quantity <= minimum_quantity");
        $stmt->bind_param("s", $department);
        $stmt->execute();
        $stats['low_stock'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();
        
    } else if ($role == 'lecturer') {
        // My requests
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM lab_requests WHERE requester_id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $stats['my_requests'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();
        
        // Pending requests
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM lab_requests WHERE requester_id = ? AND status = 'Pending'");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $stats['pending_requests'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();
        
        // Approved requests
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM lab_requests WHERE requester_id = ? AND status IN ('Approved by Technician', 'Approved by HOD', 'Completed')");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $stats['approved_requests'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();
    }
    
    return $stats;
}

function getStatusBadgeClass($status) {
    switch($status) {
        case 'Pending': return 'bg-warning';
        case 'Approved by Technician': return 'bg-info';
        case 'Approved by HOD': return 'bg-primary';
        case 'Completed': return 'bg-success';
        case 'Rejected': return 'bg-danger';
        case 'Cancelled': return 'bg-secondary';
        default: return 'bg-secondary';
    }
}

function getConditionBadgeClass($condition) {
    switch($condition) {
        case 'Good': return 'bg-success';
        case 'Fair': return 'bg-info';
        case 'Poor': return 'bg-warning';
        case 'Damaged': return 'bg-danger';
        default: return 'bg-secondary';
    }
}

function getUserProfilePicture($conn, $user_id) {
    $stmt = $conn->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    return isset($user['profile_picture']) ? $user['profile_picture'] : null;
}

function getSystemLogo($conn = null) {
    // If no connection provided, try to get one
    if ($conn === null) {
        try {
            $conn = getDBConnection();
            $close_conn = true;
        } catch (Exception $e) {
            // If database not available, return default
            return 'uploads/logo/bu-logo.png';
        }
    } else {
        $close_conn = false;
    }
    
    // Try to get logo from database
    $logo_filename = 'bu-logo.png'; // Default value
    $result = $conn->query("SELECT setting_value FROM system_settings WHERE setting_key = 'system_logo' LIMIT 1");
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $logo_filename = !empty($row['setting_value']) ? $row['setting_value'] : 'bu-logo.png';
    }
    
    if ($close_conn) {
        closeDBConnection($conn);
    }
    
    return 'uploads/logo/' . $logo_filename;
}

// Currency formatting function
function formatCurrency($amount) {
    return CURRENCY_SYMBOL . ' ' . number_format($amount, 0);
}
?>
