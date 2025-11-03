<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

// Require admin role
requireLogin();
requireRole(array('admin'));

$current_page = basename($_SERVER['PHP_SELF'], '.php');

if (!isset($conn)) {
    $conn = getDBConnection();
}

// Load profile picture into session if not already set
if (!isset($_SESSION['profile_picture']) && isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $_SESSION['profile_picture'] = $row['profile_picture'];
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>Admin - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <!-- Chart.js -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.min.css">
    
    <style>
        :root {
            --sidebar-width: 260px;
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --sidebar-bg: #2c3e50;
            --sidebar-hover: #34495e;
            --topbar-height: 60px;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
        }
        
        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            color: white;
            overflow-y: auto;
            transition: all 0.3s;
            z-index: 1000;
        }
        
        .sidebar-header {
            padding: 20px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            text-align: center;
        }
        
        .sidebar-logo {
            width: 60px;
            height: 60px;
            background: white;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
            padding: 10px;
        }
        
        .sidebar-logo img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        
        .sidebar-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
        }
        
        .sidebar-subtitle {
            font-size: 0.85rem;
            opacity: 0.9;
            margin: 5px 0 0;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .menu-section-title {
            padding: 10px 20px;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.6;
            font-weight: 600;
        }
        
        .menu-item {
            display: block;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .menu-item:hover {
            background: var(--sidebar-hover);
            color: white;
            border-left-color: var(--primary-color);
        }
        
        .menu-item.active {
            background: var(--sidebar-hover);
            color: white;
            border-left-color: var(--primary-color);
        }
        
        .menu-item i {
            width: 25px;
            margin-right: 10px;
        }
        
        .menu-badge {
            float: right;
            background: #e74c3c;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.75rem;
        }
        
        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }
        
        /* Top Bar */
        .topbar {
            background: white;
            height: var(--topbar-height);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            position: sticky;
            top: 0;
            z-index: 999;
        }
        
        .topbar-left h4 {
            margin: 0;
            color: #2c3e50;
            font-size: 1.5rem;
        }
        
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        
        .user-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .user-details {
            text-align: right;
        }
        
        .user-name {
            font-weight: 600;
            color: #2c3e50;
            font-size: 0.9rem;
        }
        
        .user-role {
            font-size: 0.75rem;
            color: #7f8c8d;
        }
        
        .notification-icon {
            position: relative;
            font-size: 1.3rem;
            color: #7f8c8d;
            cursor: pointer;
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Content Area */
        .content-area {
            padding: 30px;
        }
        
        /* Cards */
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 15px;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
        }
        
        .stat-label {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .topbar {
                padding: 0 15px;
            }
        }
        
        /* Custom Scrollbar */
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }
        
        .sidebar::-webkit-scrollbar-track {
            background: rgba(0,0,0,0.1);
        }
        
        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 3px;
        }
    </style>
    
    <?php if (isset($extra_css)): ?>
        <?php echo $extra_css; ?>
    <?php endif; ?>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <img src="<?php echo BASE_URL . getSystemLogo(isset($GLOBALS['conn']) ? $GLOBALS['conn'] : null); ?>" alt="Logo">
            </div>
            <h5 class="sidebar-title">SLIMS Admin</h5>
            <p class="sidebar-subtitle">Administrator Panel</p>
        </div>
        
        <div class="sidebar-menu">
            <div class="menu-section-title">Main Navigation</div>
            
            <a href="dashboard.php" class="menu-item <?php echo $current_page == 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i> Dashboard
            </a>
            
            <div class="menu-section-title">Management</div>
            
            <a href="users.php" class="menu-item <?php echo $current_page == 'users' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> User Management
            </a>
            
            <a href="inventory.php" class="menu-item <?php echo $current_page == 'inventory' ? 'active' : ''; ?>">
                <i class="fas fa-boxes"></i> Inventory
            </a>
            
            <a href="requests.php" class="menu-item <?php echo $current_page == 'requests' ? 'active' : ''; ?>">
                <i class="fas fa-clipboard-list"></i> Requests
                <?php
                $conn = getDBConnection();
                $result = $conn->query("SELECT COUNT(*) as count FROM lab_requests WHERE status = 'Pending'");
                $pending = $result->fetch_assoc()['count'];
                if ($pending > 0):
                ?>
                <span class="menu-badge"><?php echo $pending; ?></span>
                <?php endif; ?>
            </a>
            
            <a href="item_returns.php" class="menu-item <?php echo $current_page == 'item_returns' ? 'active' : ''; ?>">
                <i class="fas fa-undo"></i> Item Returns
                <?php
                $overdue_result = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                                                JOIN lab_requests lr ON ri.request_id = lr.request_id 
                                                WHERE ri.is_returned = 0 
                                                AND ri.expected_return_date < CURDATE() 
                                                AND ri.quantity_issued IS NOT NULL");
                $overdue = $overdue_result->fetch_assoc()['count'];
                if ($overdue > 0):
                ?>
                <span class="menu-badge"><?php echo $overdue; ?></span>
                <?php endif; ?>
            </a>
            
            <a href="maintenance.php" class="menu-item <?php echo $current_page == 'maintenance' ? 'active' : ''; ?>">
                <i class="fas fa-tools"></i> Maintenance
            </a>
            
            <div class="menu-section-title">Reports & Analytics</div>
            
            <a href="reports.php" class="menu-item <?php echo $current_page == 'reports' ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i> Reports
            </a>
            
            <a href="reports_new.php" class="menu-item <?php echo $current_page == 'reports_new' ? 'active' : ''; ?>">
                <i class="fas fa-file-alt"></i> Comprehensive Reports
            </a>
            
            <a href="analytics.php" class="menu-item <?php echo $current_page == 'analytics' ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i> Analytics
            </a>
            
            <a href="activity-logs.php" class="menu-item <?php echo $current_page == 'activity-logs' ? 'active' : ''; ?>">
                <i class="fas fa-history"></i> Activity Logs
            </a>
            
            <div class="menu-section-title">System</div>
            
            <a href="settings.php" class="menu-item <?php echo $current_page == 'settings' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i> Settings
            </a>
            
            <a href="notifications.php" class="menu-item <?php echo $current_page == 'notifications' ? 'active' : ''; ?>">
                <i class="fas fa-bell"></i> Notifications
                <?php
                require_once __DIR__ . '/../../config/notifications.php';
                $unread_notifs = getUnreadNotificationsCount($conn, $_SESSION['user_id']);
                if ($unread_notifs > 0):
                ?>
                <span class="menu-badge"><?php echo $unread_notifs; ?></span>
                <?php endif; ?>
            </a>
            
            <a href="system_announcements.php" class="menu-item <?php echo $current_page == 'system_announcements' ? 'active' : ''; ?>">
                <i class="fas fa-bullhorn"></i> System Announcements
            </a>
            
            <a href="backup.php" class="menu-item <?php echo $current_page == 'backup' ? 'active' : ''; ?>">
                <i class="fas fa-database"></i> Backup & Restore
            </a>
            
            <a href="trash.php" class="menu-item <?php echo $current_page == 'trash' ? 'active' : ''; ?>">
                <i class="fas fa-trash-restore"></i> Trash / Recycle Bin
            </a>
            
            <div class="menu-section-title">Account</div>
            
            <a href="profile.php" class="menu-item <?php echo $current_page == 'profile' ? 'active' : ''; ?>">
                <i class="fas fa-user"></i> My Profile
            </a>
            
            <a href="../logout.php" class="menu-item">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="topbar">
            <div class="topbar-left">
                <button class="btn btn-link d-md-none" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h4><?php echo isset($page_title) ? $page_title : 'Admin Dashboard'; ?></h4>
            </div>
            
            <div class="topbar-right">
                <?php require_once __DIR__ . '/../../includes/notifications_dropdown.php'; ?>
                
                <div class="user-info">
                    <div class="user-avatar">
                        <?php if (!empty($_SESSION['profile_picture']) && file_exists(__DIR__ . '/../../' . $_SESSION['profile_picture'])): ?>
                            <img src="../<?php echo htmlspecialchars($_SESSION['profile_picture']); ?>" alt="Profile">
                        <?php else: ?>
                            <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                        <div class="user-role">Administrator</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Content Area -->
        <div class="content-area">
