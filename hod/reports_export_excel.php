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

// Set headers for Excel download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="Department_Report_' . $tech_department . '_' . date('Y-m-d') . '.xls"');
header('Pragma: no-cache');
header('Expires: 0');

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid black;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #4CAF50;
            color: white;
            font-weight: bold;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 16px;
            font-weight: bold;
            margin: 20px 0 10px 0;
            padding: 10px;
            background-color: #f0f0f0;
        }
        .logo-qr-container {
            width: 100%;
            margin-bottom: 20px;
        }
        .logo-section {
            float: left;
            width: 20%;
            text-align: left;
        }
        .header-text {
            float: left;
            width: 60%;
            text-align: center;
        }
        .qr-section {
            float: right;
            width: 20%;
            text-align: right;
        }
        .logo-section img, .qr-section img {
            max-width: 100px;
            max-height: 100px;
        }
        .clear {
            clear: both;
        }
    </style>
</head>
<body>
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
                <h3>Department Report - <?php echo htmlspecialchars($tech_department); ?></h3>
            </div>
            <div class="qr-section">
                <?php 
                // Generate QR code URL for report verification
                $report_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reports.php";
                $qr_code_url = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($report_url);
                ?>
                <img src="<?php echo $qr_code_url; ?>" alt="QR Code">
                <br><small>Scan to verify</small>
            </div>
            <div class="clear"></div>
        </div>
        <p><strong>Generated:</strong> <?php echo date('F d, Y h:i A'); ?></p>
        <p><strong>Prepared By:</strong> <?php echo htmlspecialchars($_SESSION['full_name']); ?> (Head of Department)</p>
    </div>
    
    <!-- Inventory by Category -->
    <div class="section-title">Inventory by Category</div>
    <table>
        <thead>
            <tr>
                <th>Category</th>
                <th>Item Count</th>
                <th>Total Quantity</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($inventory_stats)): ?>
                <tr><td colspan="3" style="text-align: center;">No data available</td></tr>
            <?php else: ?>
                <?php foreach ($inventory_stats as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['category']); ?></td>
                    <td><?php echo number_format($row['count']); ?></td>
                    <td><?php echo number_format($row['total_qty']); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- Request Statistics -->
    <div class="section-title">Request Statistics</div>
    <table>
        <thead>
            <tr>
                <th>Status</th>
                <th>Count</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($request_stats as $status => $count): ?>
            <tr>
                <td><?php echo htmlspecialchars($status); ?></td>
                <td><?php echo number_format($count); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <!-- Low Stock Items -->
    <div class="section-title">Low Stock Items</div>
    <table>
        <thead>
            <tr>
                <th>Serial Number</th>
                <th>Item Name</th>
                <th>Category</th>
                <th>Current Qty</th>
                <th>Min Qty</th>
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
                    <td><?php echo $item['quantity']; ?></td>
                    <td><?php echo $item['minimum_quantity']; ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <br><br>
    <div>
        <p><strong>Signatures:</strong></p>
        <p>Prepared By: Head of Department - <?php echo htmlspecialchars($_SESSION['full_name']); ?> - Date: <?php echo date('F d, Y'); ?></p>
        <p>Verified By: Dean of Faculty - Name: _______________________ - Date: _______________________</p>
    </div>
    
    <div>
        <p><strong>SLIMS - Science Laboratory Inventory Management System</strong></p>
        <p><?php echo INSTITUTION; ?> - <?php echo FACULTY; ?> - <?php echo CAMPUS; ?></p>
    </div>
</body>
</html>
<?php
closeDBConnection($conn);
?>
