<?php
require_once '../config/config.php';
require_once '../config/database.php';

requireLogin();
requireRole(['technician', 'admin']);

$conn = getDBConnection();
$tech_department = $_SESSION['department'];

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Build filter SQL
$filter_sql = '';
$filter_title = 'All Items';
if ($filter == 'low_stock') {
    $filter_sql = "AND quantity <= minimum_quantity";
    $filter_title = 'Low Stock Items';
} elseif ($filter == 'expiring') {
    $filter_sql = "AND expiry_date IS NOT NULL AND DATEDIFF(expiry_date, CURDATE()) <= 30 AND DATEDIFF(expiry_date, CURDATE()) >= 0";
    $filter_title = 'Expiring Soon';
}

// Fetch items
$items = array();
$result = $conn->query("SELECT * FROM inventory_items 
                       WHERE deleted_at IS NULL AND department = '$tech_department' 
                       $filter_sql
                       ORDER BY item_name ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
}

// Set headers for Excel download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="Inventory_Report_' . $tech_department . '_' . date('Y-m-d') . '.xls"');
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
        .info {
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>SLIMS - Science Laboratory Inventory Management System</h1>
        <h2><?php echo INSTITUTION; ?> - <?php echo FACULTY; ?></h2>
        <h3>Inventory Report - <?php echo htmlspecialchars($tech_department); ?> Department</h3>
        <p><strong>Report Type:</strong> <?php echo $filter_title; ?></p>
        <p><strong>Generated:</strong> <?php echo date('F d, Y h:i A'); ?></p>
        <p><strong>Prepared By:</strong> <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
    </div>
    
    <div class="info">
        <strong>Total Items:</strong> <?php echo count($items); ?>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>Serial Number</th>
                <th>Item Name</th>
                <th>Category</th>
                <th>Quantity</th>
                <th>Unit</th>
                <th>Expiry Date</th>
                <th>Location</th>
                <th>Condition</th>
                <th>Supplier</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($items)): ?>
                <tr>
                    <td colspan="9" style="text-align: center;">No items found</td>
                </tr>
            <?php else: ?>
                <?php foreach ($items as $item): 
                    $is_expiring = false;
                    $days_to_expiry = null;
                    if (!empty($item['expiry_date']) && $item['expiry_date'] != '0000-00-00') {
                        $days_to_expiry = floor((strtotime($item['expiry_date']) - time()) / 86400);
                        $is_expiring = $days_to_expiry <= 30 && $days_to_expiry >= 0;
                    }
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['serial_number']); ?></td>
                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                    <td><?php echo htmlspecialchars($item['category']); ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td><?php echo htmlspecialchars($item['unit']); ?></td>
                    <td>
                        <?php if (!empty($item['expiry_date']) && $item['expiry_date'] != '0000-00-00'): ?>
                            <?php echo date('M d, Y', strtotime($item['expiry_date'])); ?>
                            <?php if ($is_expiring): ?>
                                (<?php echo $days_to_expiry; ?> days left)
                            <?php endif; ?>
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($item['location']); ?></td>
                    <td><?php echo htmlspecialchars($item['condition_status']); ?></td>
                    <td><?php echo htmlspecialchars(isset($item['supplier']) ? $item['supplier'] : 'N/A'); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <br><br>
    <div class="info">
        <p><strong>Signatures:</strong></p>
        <p>Prepared By: Lab Technician - <?php echo htmlspecialchars($_SESSION['full_name']); ?> - Date: <?php echo date('F d, Y'); ?></p>
        <p>Verified By: Head of Department - Name: _______________________ - Date: _______________________</p>
    </div>
    
    <div class="info">
        <p><strong>SLIMS - Science Laboratory Inventory Management System</strong></p>
        <p><?php echo INSTITUTION; ?> - <?php echo FACULTY; ?> - <?php echo CAMPUS; ?></p>
    </div>
</body>
</html>
<?php
closeDBConnection($conn);
?>
