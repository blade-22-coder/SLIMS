<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

requireLogin();
requireRole(['hod', 'admin']);

$conn = getDBConnection();
$hod_department = $_SESSION['department'];

// Get date range filter
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-d', strtotime('-30 days'));
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');

// Get staff members (technicians in department)
$staff = array();
$staff_query = "SELECT user_id, full_name, email, created_at 
                FROM users 
                WHERE role = 'technician' 
                AND department = '$hod_department'
                AND deleted_at IS NULL
                ORDER BY full_name";
$staff_result = $conn->query($staff_query);
while ($row = $staff_result->fetch_assoc()) {
    $staff[] = $row;
}

// Get activity statistics for each staff member
$staff_stats = array();
foreach ($staff as $member) {
    $user_id = $member['user_id'];
    
    // Get activity counts
    $activities_result = $conn->query("SELECT COUNT(*) as count FROM activity_logs 
                                       WHERE user_id = $user_id 
                                       AND DATE(timestamp) BETWEEN '$date_from' AND '$date_to'");
    $activities = $activities_result ? $activities_result->fetch_assoc()['count'] : 0;
    
    // Get requests processed
    $requests_result = $conn->query("SELECT COUNT(*) as count FROM lab_requests 
                                     WHERE approved_by_technician = $user_id 
                                     AND DATE(technician_approval_date) BETWEEN '$date_from' AND '$date_to'");
    $requests_approved = $requests_result ? $requests_result->fetch_assoc()['count'] : 0;
    
    // Get items added
    $items_result = $conn->query("SELECT COUNT(*) as count FROM inventory_items 
                                  WHERE created_by = $user_id 
                                  AND department = '$hod_department'
                                  AND DATE(created_at) BETWEEN '$date_from' AND '$date_to'");
    $items_added = $items_result ? $items_result->fetch_assoc()['count'] : 0;
    
    // Get returns processed
    $returns_result = $conn->query("SELECT COUNT(*) as count FROM request_items ri
                                    JOIN lab_requests lr ON ri.request_id = lr.request_id
                                    WHERE lr.department = '$hod_department'
                                    AND ri.is_returned = 1
                                    AND DATE(ri.actual_return_date) BETWEEN '$date_from' AND '$date_to'");
    $returns_processed = $returns_result ? $returns_result->fetch_assoc()['count'] : 0;
    
    // Get maintenance records
    $maintenance_result = $conn->query("SELECT COUNT(*) as count FROM maintenance_records mr
                                       JOIN inventory_items ii ON mr.item_id = ii.item_id
                                       WHERE mr.performed_by = $user_id 
                                       AND ii.department = '$hod_department'
                                       AND DATE(mr.maintenance_date) BETWEEN '$date_from' AND '$date_to'");
    $maintenance_done = $maintenance_result ? $maintenance_result->fetch_assoc()['count'] : 0;
    
    $staff_stats[$user_id] = array(
        'activities' => $activities,
        'requests_approved' => $requests_approved,
        'items_added' => $items_added,
        'returns_processed' => $returns_processed,
        'maintenance_done' => $maintenance_done
    );
}

// Calculate totals
$total_activities = 0;
$total_requests = 0;
$total_items = 0;
$total_returns = 0;
$total_maintenance = 0;

foreach ($staff_stats as $stats) {
    $total_activities += $stats['activities'];
    $total_requests += $stats['requests_approved'];
    $total_items += $stats['items_added'];
    $total_returns += $stats['returns_processed'];
    $total_maintenance += $stats['maintenance_done'];
}

// Get system logo path
$logo_path = getSystemLogo($conn);
$full_logo_path = '../' . $logo_path;

// Generate QR code data
$report_url = BASE_URL . 'hod/staff_activity.php';
$qr_code_url = 'https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=' . urlencode($report_url);

closeDBConnection($conn);

// Set headers for PDF download
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Staff Activity Report - <?php echo $hod_department; ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            margin: 15px;
        }
        .header {
            position: relative;
            margin-bottom: 25px;
            border-bottom: 3px solid #667eea;
            padding-bottom: 15px;
        }
        .header-content {
            text-align: center;
            padding: 0 120px;
        }
        .logo {
            position: absolute;
            left: 0;
            top: 0;
            width: 100px;
            height: 100px;
        }
        .logo img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        .qr-code {
            position: absolute;
            right: 0;
            top: 0;
            width: 100px;
            height: 100px;
        }
        .qr-code img {
            width: 100%;
            height: 100%;
        }
        .header h1 {
            margin: 0;
            font-size: 22px;
            color: #333;
            font-weight: bold;
        }
        .header h2 {
            margin: 5px 0;
            font-size: 16px;
            color: #667eea;
            font-weight: bold;
        }
        .header p {
            margin: 3px 0;
            color: #666;
            font-size: 10px;
        }
        .summary-box {
            background-color: #f8f9fa;
            padding: 15px;
            margin-bottom: 20px;
            border-left: 4px solid #667eea;
        }
        .summary-item {
            display: inline-block;
            width: 18%;
            margin: 5px 1%;
            text-align: center;
        }
        .summary-label {
            font-size: 9px;
            color: #666;
        }
        .summary-value {
            font-size: 20px;
            font-weight: bold;
            color: #667eea;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th {
            background-color: #667eea;
            color: white;
            padding: 8px 5px;
            text-align: left;
            font-weight: bold;
            font-size: 10px;
        }
        td {
            padding: 6px 5px;
            border-bottom: 1px solid #ddd;
            font-size: 10px;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .badge {
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
            display: inline-block;
        }
        .badge-success { background-color: #28a745; color: white; }
        .badge-info { background-color: #17a2b8; color: white; }
        .badge-warning { background-color: #ffc107; color: #000; }
        .badge-danger { background-color: #dc3545; color: white; }
        .total-row {
            background-color: #e9ecef !important;
            font-weight: bold;
        }
        .signatures {
            margin-top: 50px;
            page-break-inside: avoid;
        }
        .signature-section {
            display: inline-block;
            width: 45%;
            margin: 20px 2%;
            vertical-align: top;
        }
        .signature-line {
            border-top: 2px solid #333;
            margin-top: 60px;
            padding-top: 5px;
            font-weight: bold;
        }
        .signature-label {
            font-size: 10px;
            color: #666;
            margin-top: 3px;
        }
        .slims-watermark {
            position: fixed;
            bottom: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 120px;
            color: rgba(102, 126, 234, 0.05);
            font-weight: bold;
            z-index: -1;
            pointer-events: none;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 9px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        @media print {
            body { margin: 10px; }
            table { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="slims-watermark">SLIMS</div>
    <div class="header">
        <div class="logo">
            <?php if (file_exists($full_logo_path)): ?>
                <img src="<?php echo $full_logo_path; ?>" alt="Logo">
            <?php endif; ?>
        </div>
        
        <div class="header-content">
            <h1><?php echo INSTITUTION; ?></h1>
            <h2>Staff Activity Report - <?php echo $hod_department; ?> Department</h2>
            <p>Period: <?php echo date('M d, Y', strtotime($date_from)); ?> to <?php echo date('M d, Y', strtotime($date_to)); ?></p>
            <p>Generated: <?php echo date('F d, Y h:i A'); ?></p>
        </div>
        
        <div class="qr-code">
            <img src="<?php echo $qr_code_url; ?>" alt="QR Code">
        </div>
    </div>
    
    <div class="summary-box">
        <div class="summary-item">
            <div class="summary-label">Total Activities</div>
            <div class="summary-value"><?php echo $total_activities; ?></div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Requests Approved</div>
            <div class="summary-value"><?php echo $total_requests; ?></div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Items Added</div>
            <div class="summary-value"><?php echo $total_items; ?></div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Returns Processed</div>
            <div class="summary-value"><?php echo $total_returns; ?></div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Maintenance Done</div>
            <div class="summary-value"><?php echo $total_maintenance; ?></div>
        </div>
    </div>
    
    <h3 style="color: #667eea; margin-bottom: 10px;">Staff Performance Summary</h3>
    <table>
        <thead>
            <tr>
                <th>Staff Member</th>
                <th>Email</th>
                <th>Activities</th>
                <th>Requests</th>
                <th>Items</th>
                <th>Returns</th>
                <th>Maintenance</th>
                <th>Total Tasks</th>
                <th>Performance</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($staff)): ?>
                <tr><td colspan="9" style="text-align: center;">No staff members found</td></tr>
            <?php else: ?>
                <?php foreach ($staff as $member): 
                    $stats = $staff_stats[$member['user_id']];
                    $total_tasks = $stats['requests_approved'] + $stats['items_added'] + $stats['returns_processed'] + $stats['maintenance_done'];
                    
                    // Calculate performance rating
                    if ($total_tasks >= 50) {
                        $performance = 'Excellent';
                        $badge_class = 'badge-success';
                    } elseif ($total_tasks >= 30) {
                        $performance = 'Good';
                        $badge_class = 'badge-info';
                    } elseif ($total_tasks >= 15) {
                        $performance = 'Average';
                        $badge_class = 'badge-warning';
                    } else {
                        $performance = 'Low';
                        $badge_class = 'badge-danger';
                    }
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($member['full_name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($member['email']); ?></td>
                    <td><?php echo $stats['activities']; ?></td>
                    <td><?php echo $stats['requests_approved']; ?></td>
                    <td><?php echo $stats['items_added']; ?></td>
                    <td><?php echo $stats['returns_processed']; ?></td>
                    <td><?php echo $stats['maintenance_done']; ?></td>
                    <td><strong><?php echo $total_tasks; ?></strong></td>
                    <td>
                        <span class="badge <?php echo $badge_class; ?>">
                            <?php echo $performance; ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="2"><strong>TOTAL</strong></td>
                    <td><strong><?php echo $total_activities; ?></strong></td>
                    <td><strong><?php echo $total_requests; ?></strong></td>
                    <td><strong><?php echo $total_items; ?></strong></td>
                    <td><strong><?php echo $total_returns; ?></strong></td>
                    <td><strong><?php echo $total_maintenance; ?></strong></td>
                    <td><strong><?php echo $total_requests + $total_items + $total_returns + $total_maintenance; ?></strong></td>
                    <td></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div style="margin-top: 20px; padding: 10px; background-color: #d1ecf1; border-left: 4px solid #0c5460;">
        <strong>Performance Criteria:</strong><br>
        <span class="badge badge-success">Excellent</span> 50+ tasks | 
        <span class="badge badge-info">Good</span> 30-49 tasks | 
        <span class="badge badge-warning">Average</span> 15-29 tasks | 
        <span class="badge badge-danger">Low</span> &lt; 15 tasks
    </div>
    
    <!-- Signature Section -->
    <div class="signatures">
        <div class="signature-section">
            <div class="signature-line">
                _________________________________
            </div>
            <div class="signature-label">
                Prepared By: Head of Department<br>
                Name: <?php echo htmlspecialchars($_SESSION['full_name']); ?><br>
                Date: <?php echo date('F d, Y'); ?>
            </div>
        </div>
        
        <div class="signature-section">
            <div class="signature-line">
                _________________________________
            </div>
            <div class="signature-label">
                Reviewed By: Dean<br>
                Name: _______________________<br>
                Date: _______________________
            </div>
        </div>
    </div>
    
    <div class="footer">
        <p><strong>SLIMS</strong> - Science Laboratory Inventory Management System</p>
        <p>This is a computer-generated report from <?php echo SITE_NAME; ?></p>
        <p><?php echo INSTITUTION; ?> - <?php echo FACULTY; ?> - <?php echo CAMPUS; ?></p>
    </div>
    
    <script>
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html>
