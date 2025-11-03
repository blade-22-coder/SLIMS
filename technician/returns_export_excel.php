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
if ($filter == 'pending') {
    $filter_sql = "AND ri.is_returned = 0 AND ri.quantity_issued IS NOT NULL";
    $filter_title = 'Pending Returns';
} elseif ($filter == 'returned') {
    $filter_sql = "AND ri.is_returned = 1";
    $filter_title = 'Returned Items';
} elseif ($filter == 'overdue') {
    $filter_sql = "AND ri.is_returned = 0 AND ri.expected_return_date < CURDATE() AND ri.quantity_issued IS NOT NULL";
    $filter_title = 'Overdue Returns';
}

// Fetch items
$items = array();
$query = "SELECT ri.*, lr.request_code, lr.required_date,
          ii.item_name, ii.serial_number, ii.unit,
          u.full_name as requester_name
          FROM request_items ri
          JOIN lab_requests lr ON ri.request_id = lr.request_id
          JOIN inventory_items ii ON ri.item_id = ii.item_id
          JOIN users u ON lr.requester_id = u.user_id
          WHERE lr.department = '$tech_department'
          $filter_sql
          ORDER BY ri.issue_date DESC, ri.expected_return_date ASC";

$result = $conn->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
}

// Set headers for Excel download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="Returns_Report_' . $tech_department . '_' . date('Y-m-d') . '.xls"');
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
        <h3>Item Returns Report - <?php echo htmlspecialchars($tech_department); ?> Department</h3>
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
                <th>Request Code</th>
                <th>Item Name</th>
                <th>Serial Number</th>
                <th>Requester</th>
                <th>Qty Issued</th>
                <th>Issue Date</th>
                <th>Expected Return</th>
                <th>Actual Return</th>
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
                    <td><?php echo htmlspecialchars($item['request_code']); ?></td>
                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                    <td><?php echo htmlspecialchars($item['serial_number']); ?></td>
                    <td><?php echo htmlspecialchars($item['requester_name']); ?></td>
                    <td><?php echo $item['quantity_issued']; ?> <?php echo htmlspecialchars($item['unit']); ?></td>
                    <td><?php echo $item['issue_date'] ? date('M d, Y', strtotime($item['issue_date'])) : 'N/A'; ?></td>
                    <td><?php echo $item['expected_return_date'] ? date('M d, Y', strtotime($item['expected_return_date'])) : 'N/A'; ?></td>
                    <td><?php echo $item['actual_return_date'] ? date('M d, Y', strtotime($item['actual_return_date'])) : '-'; ?></td>
                    <td>
                        <?php if ($item['return_condition']): ?>
                            <?php echo $item['return_condition']; ?>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($item['is_returned']): ?>
                            Returned
                        <?php elseif ($is_overdue): ?>
                            Overdue
                        <?php else: ?>
                            Pending Return
                        <?php endif; ?>
                    </td>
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
