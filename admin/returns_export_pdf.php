<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

requireLogin();
requireRole(['admin']);

$conn = getDBConnection();

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'issued';
$department_filter = isset($_GET['department']) ? $_GET['department'] : 'all';
$filter_title = 'All Items';

$filter_sql = '';
$dept_sql = '';

if ($filter == 'issued') {
    $filter_sql = "AND ri.is_returned = 0 AND ri.quantity_issued IS NOT NULL";
    $filter_title = 'Currently Issued Items';
} elseif ($filter == 'returned') {
    $filter_sql = "AND ri.is_returned = 1";
    $filter_title = 'Returned Items';
} elseif ($filter == 'overdue') {
    $filter_sql = "AND ri.is_returned = 0 AND ri.expected_return_date < CURDATE() AND ri.quantity_issued IS NOT NULL";
    $filter_title = 'Overdue Returns';
}

if ($department_filter != 'all') {
    $dept_sql = "AND lr.department = '" . $conn->real_escape_string($department_filter) . "'";
}

// Fetch items
$items = array();
$query = "SELECT ri.*, lr.request_code, lr.required_date, lr.department,
          ii.item_name, ii.item_code, ii.unit,
          u.full_name as requester_name
          FROM request_items ri
          JOIN lab_requests lr ON ri.request_id = lr.request_id
          JOIN inventory_items ii ON ri.item_id = ii.item_id
          JOIN users u ON lr.requester_id = u.user_id
          WHERE 1=1
          $filter_sql
          $dept_sql
          ORDER BY ri.issue_date DESC, ri.expected_return_date ASC";

$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

// Get statistics
$total_issued = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                              JOIN lab_requests lr ON ri.request_id = lr.request_id 
                              WHERE ri.is_returned = 0 AND ri.quantity_issued IS NOT NULL")->fetch_assoc()['count'];

$total_returned = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                                JOIN lab_requests lr ON ri.request_id = lr.request_id 
                                WHERE ri.is_returned = 1")->fetch_assoc()['count'];

$total_overdue = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                               JOIN lab_requests lr ON ri.request_id = lr.request_id 
                               WHERE ri.is_returned = 0 
                               AND ri.expected_return_date < CURDATE() 
                               AND ri.quantity_issued IS NOT NULL")->fetch_assoc()['count'];

// Get system logo path
$logo_path = getSystemLogo($conn);
$full_logo_path = '../' . $logo_path;

// Generate QR code data
$report_url = BASE_URL . 'admin/item_returns.php?filter=' . $filter . '&department=' . $department_filter;
$qr_code_url = 'https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=' . urlencode($report_url);

closeDBConnection($conn);

// Set headers for PDF download
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Item Returns Report - Admin</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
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
        .info {
            background-color: #f8f9fa;
            padding: 10px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 9px;
        }
        th {
            background-color: #667eea;
            color: white;
            padding: 6px 4px;
            text-align: left;
            font-weight: bold;
            font-size: 9px;
        }
        td {
            padding: 5px 4px;
            border-bottom: 1px solid #ddd;
            font-size: 9px;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .badge {
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: bold;
            display: inline-block;
        }
        .badge-success { background-color: #28a745; color: white; }
        .badge-warning { background-color: #ffc107; color: #000; }
        .badge-danger { background-color: #dc3545; color: white; }
        .badge-info { background-color: #17a2b8; color: white; }
        .signatures {
            margin-top: 50px;
            page-break-inside: avoid;
        }
        .signature-section {
            display: inline-block;
            width: 30%;
            margin: 20px 1.5%;
            vertical-align: top;
        }
        .signature-line {
            border-top: 2px solid #333;
            margin-top: 60px;
            padding-top: 5px;
            font-weight: bold;
        }
        .signature-label {
            font-size: 9px;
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
            <h2>Item Returns Report - All Departments</h2>
            <p><?php echo $filter_title; ?></p>
            <?php if ($department_filter != 'all'): ?>
                <p>Department: <?php echo htmlspecialchars($department_filter); ?></p>
            <?php endif; ?>
            <p>Generated: <?php echo date('F d, Y h:i A'); ?></p>
        </div>
        
        <div class="qr-code">
            <img src="<?php echo $qr_code_url; ?>" alt="QR Code">
        </div>
    </div>
    
    <div class="info">
        <strong>Summary:</strong> 
        Currently Issued: <?php echo $total_issued; ?> | 
        Total Returned: <?php echo $total_returned; ?> | 
        Overdue: <?php echo $total_overdue; ?>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>Request</th>
                <th>Dept</th>
                <th>Item</th>
                <th>Requester</th>
                <th>Qty</th>
                <th>Issue Date</th>
                <th>Expected</th>
                <th>Actual</th>
                <th>Condition</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($items)): ?>
                <tr><td colspan="10" style="text-align: center;">No items found</td></tr>
            <?php else: ?>
                <?php foreach ($items as $item): 
                    $is_overdue = !$item['is_returned'] && strtotime($item['expected_return_date']) < time();
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($item['request_code']); ?></strong></td>
                    <td><?php echo htmlspecialchars($item['department']); ?></td>
                    <td>
                        <?php echo htmlspecialchars($item['item_name']); ?><br>
                        <small><?php echo htmlspecialchars($item['item_code']); ?></small>
                    </td>
                    <td><?php echo htmlspecialchars($item['requester_name']); ?></td>
                    <td><?php echo $item['quantity_issued']; ?> <?php echo htmlspecialchars($item['unit']); ?></td>
                    <td><?php echo $item['issue_date'] ? date('M d, Y', strtotime($item['issue_date'])) : 'N/A'; ?></td>
                    <td><?php echo $item['expected_return_date'] ? date('M d, Y', strtotime($item['expected_return_date'])) : 'N/A'; ?></td>
                    <td><?php echo $item['actual_return_date'] ? date('M d, Y', strtotime($item['actual_return_date'])) : '-'; ?></td>
                    <td>
                        <?php if ($item['return_condition']): ?>
                            <span class="badge badge-<?php echo $item['return_condition'] == 'Good' ? 'success' : ($item['return_condition'] == 'Lost' ? 'danger' : 'warning'); ?>">
                                <?php echo $item['return_condition']; ?>
                            </span>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge badge-<?php echo $item['is_returned'] ? 'success' : ($is_overdue ? 'danger' : 'warning'); ?>">
                            <?php echo $item['is_returned'] ? 'Returned' : ($is_overdue ? 'Overdue' : 'Issued'); ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- Signature Section -->
    <div class="signatures">
        <div class="signature-section">
            <div class="signature-line">
                _______________________
            </div>
            <div class="signature-label">
                Prepared By: Administrator<br>
                Name: <?php echo htmlspecialchars($_SESSION['full_name']); ?><br>
                Date: <?php echo date('F d, Y'); ?>
            </div>
        </div>
        
        <div class="signature-section">
            <div class="signature-line">
                _______________________
            </div>
            <div class="signature-label">
                Reviewed By: HOD<br>
                Name: _______________<br>
                Date: _______________
            </div>
        </div>
        
        <div class="signature-section">
            <div class="signature-line">
                _______________________
            </div>
            <div class="signature-label">
                Approved By: Dean<br>
                Name: _______________<br>
                Date: _______________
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
