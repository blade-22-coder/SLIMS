<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

requireLogin();
requireRole(['technician', 'admin']);

$conn = getDBConnection();
$tech_department = $_SESSION['department'];

// Inventory summary
$inventory_stats = array();
$result = $conn->query("SELECT category, COUNT(*) as count, SUM(quantity) as total_qty 
                       FROM inventory_items 
                       WHERE deleted_at IS NULL AND department = '$tech_department' 
                       GROUP BY category");
while ($row = $result->fetch_assoc()) {
    $inventory_stats[] = $row;
}

// Request statistics
$request_stats = array();
$statuses = array('Pending', 'Approved by Technician', 'Approved by HOD', 'Completed', 'Rejected');
foreach ($statuses as $status) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM lab_requests WHERE status = ? AND department = ?");
    $stmt->bind_param("ss", $status, $tech_department);
    $stmt->execute();
    $request_stats[$status] = $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();
}

// Low stock items
$low_stock_items = array();
$result = $conn->query("SELECT * FROM inventory_items WHERE deleted_at IS NULL AND department = '$tech_department' AND quantity <= minimum_quantity ORDER BY quantity ASC LIMIT 10");
while ($row = $result->fetch_assoc()) {
    $low_stock_items[] = $row;
}

// Expiring items
$expiring_items = array();
$result = $conn->query("SELECT * FROM inventory_items 
                       WHERE deleted_at IS NULL AND department = '$tech_department' 
                       AND expiry_date IS NOT NULL 
                       AND DATEDIFF(expiry_date, CURDATE()) <= 30 
                       AND DATEDIFF(expiry_date, CURDATE()) >= 0
                       ORDER BY expiry_date ASC");
while ($row = $result->fetch_assoc()) {
    $expiring_items[] = $row;
}

// Maintenance statistics
$maintenance_stats = array();
$maint_statuses = array('Scheduled', 'In Progress', 'Completed');
foreach ($maint_statuses as $status) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM maintenance_records mr
                           JOIN inventory_items ii ON mr.item_id = ii.item_id
                           WHERE mr.status = ? AND ii.department = ? AND mr.deleted_at IS NULL");
    $stmt->bind_param("ss", $status, $tech_department);
    $stmt->execute();
    $maintenance_stats[$status] = $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();
}

// Transaction summary
$transaction_summary = array();
$result = $conn->query("SELECT it.transaction_type, COUNT(*) as count, SUM(it.quantity) as total_qty
                       FROM inventory_transactions it
                       JOIN inventory_items ii ON it.item_id = ii.item_id
                       WHERE ii.department = '$tech_department'
                       AND it.transaction_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                       GROUP BY it.transaction_type");
while ($row = $result->fetch_assoc()) {
    $transaction_summary[] = $row;
}

// Get system logo path
$logo_path = getSystemLogo($conn);
$full_logo_path = '../' . $logo_path;

// Generate QR code data (URL to reports page)
$report_url = BASE_URL . 'technician/reports.php';
$qr_code_url = 'https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=' . urlencode($report_url);

closeDBConnection($conn);

// Set headers for PDF download
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Department Reports - <?php echo $tech_department; ?></title>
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
        .section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }
        .section-title {
            background-color: #667eea;
            color: white;
            padding: 8px;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th {
            background-color: #f0f0f0;
            padding: 8px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #ddd;
            font-size: 10px;
        }
        td {
            padding: 6px 8px;
            border: 1px solid #ddd;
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
        .badge-danger { background-color: #dc3545; color: white; }
        .badge-warning { background-color: #ffc107; color: #000; }
        .badge-success { background-color: #28a745; color: white; }
        .badge-info { background-color: #17a2b8; color: white; }
        .badge-primary { background-color: #007bff; color: white; }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 9px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        .summary-box {
            background-color: #f8f9fa;
            padding: 10px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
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
        @media print {
            body { margin: 10px; }
            .section { page-break-inside: avoid; }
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
            <h2>Department Reports - <?php echo $tech_department; ?> Department</h2>
            <p>Generated: <?php echo date('F d, Y h:i A'); ?></p>
            <p><?php echo FACULTY; ?> - <?php echo CAMPUS; ?></p>
        </div>
        
        <div class="qr-code">
            <img src="<?php echo $qr_code_url; ?>" alt="QR Code">
        </div>
    </div>
    
    <!-- Inventory by Category -->
    <div class="section">
        <div class="section-title">Inventory by Category</div>
        <table>
            <thead>
                <tr>
                    <th>Category</th>
                    <th style="text-align: right;">Item Count</th>
                    <th style="text-align: right;">Total Quantity</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($inventory_stats)): ?>
                    <tr><td colspan="3" style="text-align: center;">No data available</td></tr>
                <?php else: ?>
                    <?php foreach ($inventory_stats as $row): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($row['category']); ?></strong></td>
                        <td style="text-align: right;"><?php echo number_format($row['count']); ?></td>
                        <td style="text-align: right;"><?php echo number_format($row['total_qty']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Request Statistics -->
    <div class="section">
        <div class="section-title">Request Statistics</div>
        <table>
            <thead>
                <tr>
                    <th>Status</th>
                    <th style="text-align: right;">Count</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($request_stats as $status => $count): ?>
                <tr>
                    <td><?php echo htmlspecialchars($status); ?></td>
                    <td style="text-align: right;"><strong><?php echo $count; ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Maintenance Statistics -->
    <div class="section">
        <div class="section-title">Maintenance Statistics</div>
        <table>
            <thead>
                <tr>
                    <th>Status</th>
                    <th style="text-align: right;">Count</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($maintenance_stats as $status => $count): ?>
                <tr>
                    <td><?php echo htmlspecialchars($status); ?></td>
                    <td style="text-align: right;"><strong><?php echo $count; ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Transaction Summary -->
    <div class="section">
        <div class="section-title">Transaction Summary (Last 30 Days)</div>
        <table>
            <thead>
                <tr>
                    <th>Transaction Type</th>
                    <th style="text-align: right;">Number of Transactions</th>
                    <th style="text-align: right;">Total Quantity</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transaction_summary)): ?>
                    <tr><td colspan="3" style="text-align: center;">No transactions in the last 30 days</td></tr>
                <?php else: ?>
                    <?php foreach ($transaction_summary as $trans): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($trans['transaction_type']); ?></td>
                        <td style="text-align: right;"><?php echo $trans['count']; ?></td>
                        <td style="text-align: right;"><?php echo $trans['total_qty']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Expiring Items -->
    <div class="section">
        <div class="section-title">Items Expiring Soon (Next 30 Days)</div>
        <table>
            <thead>
                <tr>
                    <th>Serial Number</th>
                    <th>Item Name</th>
                    <th>Category</th>
                    <th>Expiry Date</th>
                    <th>Days Left</th>
                    <th>Quantity</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($expiring_items)): ?>
                    <tr><td colspan="6" style="text-align: center;">No items expiring in the next 30 days</td></tr>
                <?php else: ?>
                    <?php foreach ($expiring_items as $item): 
                        $days_left = floor((strtotime($item['expiry_date']) - time()) / 86400);
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['serial_number']); ?></td>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td><?php echo htmlspecialchars($item['category']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($item['expiry_date'])); ?></td>
                        <td>
                            <span class="badge <?php echo $days_left <= 7 ? 'badge-danger' : ($days_left <= 14 ? 'badge-warning' : 'badge-info'); ?>">
                                <?php echo $days_left; ?> days
                            </span>
                        </td>
                        <td><?php echo $item['quantity']; ?> <?php echo htmlspecialchars($item['unit']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Low Stock Items -->
    <div class="section">
        <div class="section-title">Low Stock Items</div>
        <table>
            <thead>
                <tr>
                    <th>Serial Number</th>
                    <th>Item Name</th>
                    <th>Category</th>
                    <th style="text-align: right;">Current Qty</th>
                    <th style="text-align: right;">Min Qty</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($low_stock_items)): ?>
                    <tr><td colspan="5" style="text-align: center;">No low stock items</td></tr>
                <?php else: ?>
                    <?php foreach ($low_stock_items as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['serial_number']); ?></td>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td><?php echo htmlspecialchars($item['category']); ?></td>
                        <td style="text-align: right;">
                            <span class="badge badge-danger"><?php echo $item['quantity']; ?></span>
                        </td>
                        <td style="text-align: right;"><?php echo $item['minimum_quantity']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Signature Section -->
    <div class="signatures">
        <div class="signature-section">
            <div class="signature-line">
                _________________________________
            </div>
            <div class="signature-label">
                Prepared By: Lab Technician<br>
                Name: <?php echo htmlspecialchars($_SESSION['full_name']); ?><br>
                Date: <?php echo date('F d, Y'); ?>
            </div>
        </div>
        
        <div class="signature-section">
            <div class="signature-line">
                _________________________________
            </div>
            <div class="signature-label">
                Reviewed By: Head of Department<br>
                Name: _______________________<br>
                Date: _______________________
            </div>
        </div>
        
        <div class="signature-section">
            <div class="signature-line">
                _________________________________
            </div>
            <div class="signature-label">
                Approved By: Dean/Director<br>
                Name: _______________________<br>
                Date: _______________________
            </div>
        </div>
    </div>
    
    <div class="footer">
        <p><strong>SLIMS</strong> - Science Laboratory Inventory Management System</p>
        <p>This is a computer-generated report from <?php echo SITE_NAME; ?></p>
        <p><?php echo INSTITUTION; ?> - <?php echo FACULTY; ?> - <?php echo CAMPUS; ?></p>
        <p>Report generated on <?php echo date('F d, Y \a\t h:i A'); ?></p>
    </div>
    
    <script>
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html>
