<?php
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

// Expiring items
$expiring_items = array();
$result = $conn->query("SELECT * FROM inventory_items 
                       WHERE deleted_at IS NULL AND department = '$tech_department' 
                       AND expiry_date IS NOT NULL 
                       AND DATEDIFF(expiry_date, CURDATE()) <= 30 
                       AND DATEDIFF(expiry_date, CURDATE()) >= 0
                       ORDER BY expiry_date ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $expiring_items[] = $row;
    }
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
    </style>
</head>
<body>
    <div class="header">
        <h1>SLIMS - Science Laboratory Inventory Management System</h1>
        <h2><?php echo INSTITUTION; ?> - <?php echo FACULTY; ?></h2>
        <h3>Department Report - <?php echo htmlspecialchars($tech_department); ?></h3>
        <p><strong>Generated:</strong> <?php echo date('F d, Y h:i A'); ?></p>
        <p><strong>Prepared By:</strong> <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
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
    
    <!-- Expiring Items -->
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
                    <td><?php echo $days_left; ?> days</td>
                    <td><?php echo $item['quantity']; ?> <?php echo htmlspecialchars($item['unit']); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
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
        <p>Prepared By: Lab Technician - <?php echo htmlspecialchars($_SESSION['full_name']); ?> - Date: <?php echo date('F d, Y'); ?></p>
        <p>Verified By: Head of Department - Name: _______________________ - Date: _______________________</p>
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
