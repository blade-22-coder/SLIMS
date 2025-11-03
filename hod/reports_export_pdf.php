<?php
require_once '../config/config.php';
require_once '../config/database.php';

requireLogin();
requireRole(['hod', 'admin']);

$conn = getDBConnection();
$tech_department = $_SESSION['department'];

// Inventory summary
$inventory_stats = array();
$result = $conn->query("SELECT category, COUNT(*) as count, SUM(quantity) as total_qty 
                       FROM inventory_items 
                       WHERE deleted_at IS NULL AND department = '$tech_department' 
                       GROUP BY category");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $inventory_stats[] = $row;
    }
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
$result = $conn->query("SELECT * FROM inventory_items 
                       WHERE deleted_at IS NULL AND department = '$tech_department' 
                       AND quantity <= minimum_quantity 
                       ORDER BY quantity ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $low_stock_items[] = $row;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Department Report - <?php echo $tech_department; ?></title>
    <style>
        @page {
            margin: 20mm;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 11pt;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #333;
            padding-bottom: 15px;
        }
        .header h1 {
            margin: 0;
            font-size: 20pt;
            color: #2c3e50;
        }
        .header h2 {
            margin: 5px 0;
            font-size: 14pt;
            color: #34495e;
        }
        .header p {
            margin: 3px 0;
            font-size: 10pt;
            color: #7f8c8d;
        }
        .info {
            background-color: #ecf0f1;
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }
        .section-title {
            font-size: 14pt;
            font-weight: bold;
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            padding-bottom: 5px;
            margin-bottom: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid #bdc3c7;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #3498db;
            color: white;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 9pt;
            font-weight: bold;
        }
        .badge-danger {
            background-color: #e74c3c;
            color: white;
        }
        .badge-warning {
            background-color: #f39c12;
            color: white;
        }
        .badge-success {
            background-color: #27ae60;
            color: white;
        }
        .signatures {
            margin-top: 40px;
            page-break-inside: avoid;
        }
        .signature-section {
            display: inline-block;
            width: 45%;
            margin-top: 20px;
        }
        .signature-line {
            border-top: 1px solid #333;
            margin-top: 50px;
            padding-top: 5px;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 9pt;
            color: #7f8c8d;
            border-top: 1px solid #bdc3c7;
            padding-top: 10px;
        }
        .logo-qr-container {
            display: table;
            width: 100%;
            margin-bottom: 20px;
        }
        .logo-section {
            display: table-cell;
            width: 20%;
            vertical-align: middle;
            text-align: left;
        }
        .header-text {
            display: table-cell;
            width: 60%;
            vertical-align: middle;
            text-align: center;
        }
        .qr-section {
            display: table-cell;
            width: 20%;
            vertical-align: middle;
            text-align: right;
        }
        .logo-section img, .qr-section img {
            max-width: 100px;
            max-height: 100px;
        }
    </style>
</head>
<body>
    <!-- Header with Logo and QR Code -->
    <div class="header">
        <div class="logo-qr-container">
            <div class="logo-section">
                <?php if (file_exists('../assets/images/logo.png')): ?>
                    <img src="../assets/images/logo.png" alt="System Logo">
                <?php endif; ?>
            </div>
            <div class="header-text">
                <h1>SLIMS - Science Laboratory Inventory Management System</h1>
                <h2><?php echo INSTITUTION; ?> - <?php echo FACULTY; ?></h2>
                <h2>Department Report - <?php echo htmlspecialchars($tech_department); ?></h2>
            </div>
            <div class="qr-section">
                <?php 
                // Generate QR code URL for report verification
                $report_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reports.php";
                $qr_code_url = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($report_url);
                ?>
                <img src="<?php echo $qr_code_url; ?>" alt="QR Code">
                <br><small style="font-size: 7pt;">Scan to verify</small>
            </div>
        </div>
        <p><strong>Generated:</strong> <?php echo date('F d, Y h:i A'); ?></p>
        <p><strong>Prepared By:</strong> <?php echo htmlspecialchars($_SESSION['full_name']); ?> (Head of Department)</p>
    </div>
    
    <!-- Summary Info -->
    <div class="info">
        <strong>Report Summary:</strong><br>
        Total Inventory Categories: <?php echo count($inventory_stats); ?><br>
        Low Stock Items: <?php echo count($low_stock_items); ?><br>
        Department: <?php echo htmlspecialchars($tech_department); ?>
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
                    <td style="text-align: right;"><?php echo number_format($count); ?></td>
                </tr>
                <?php endforeach; ?>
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
                <strong>Prepared By:</strong><br>
                Head of Department<br>
                Name: <?php echo htmlspecialchars($_SESSION['full_name']); ?><br>
                Date: <?php echo date('F d, Y'); ?>
            </div>
        </div>
        <div class="signature-section" style="float: right;">
            <div class="signature-line">
                <strong>Verified By:</strong><br>
                Dean of Faculty<br>
                Name: _______________________<br>
                Date: _______________________
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <div class="footer">
        <strong>SLIMS - Science Laboratory Inventory Management System</strong><br>
        <?php echo INSTITUTION; ?> - <?php echo FACULTY; ?> - <?php echo CAMPUS; ?><br>
        This is a computer-generated report
    </div>
    
    <script>
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html>
<?php
closeDBConnection($conn);
?>
