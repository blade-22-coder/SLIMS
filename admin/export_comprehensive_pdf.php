<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Optional debug mode: visit ?debug=1 to enable error display and inline markers
$DEBUG = false;
if (isset($_GET['debug']) && $_GET['debug'] === '1') {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
    $DEBUG = true;
}

// Require admin role
requireLogin();
requireRole(array('admin'));

$conn = getDBConnection();
if ($DEBUG) { echo "<!-- debug: connected to db -->\n"; }

// Get report type from POST (kept for compatibility, but comprehensive prints all sections)
$report_type = isset($_POST['report_type']) ? $_POST['report_type'] : 'all';

// INVENTORY REPORTS DATA
// Initialize all report arrays to prevent undefined variable errors
$category_report = array();
$department_report = array();
$expiry_report = array();
$low_stock = array();
$condition_report = array();
$maintenance_by_type = array();
$maintenance_by_status = array();
$maintenance_by_dept = array();

$result = $conn->query("SELECT category, 
                       COUNT(*) as item_count,
                       SUM(quantity) as total_quantity,
                       SUM(quantity * purchase_price) as total_value,
                       AVG(purchase_price) as avg_price
                       FROM inventory_items 
                       WHERE deleted_at IS NULL
                       GROUP BY category");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $category_report[] = $row;
    }
}
if ($DEBUG) { echo "<!-- debug: category_report rows=" . count($category_report) . " -->\n"; }

// Fetch department report
$result = $conn->query("SELECT department, 
                       COUNT(*) as item_count,
                       SUM(quantity) as total_quantity,
                       SUM(quantity * purchase_price) as total_value,
                       SUM(CASE WHEN quantity <= minimum_quantity THEN 1 ELSE 0 END) as low_stock_count
                       FROM inventory_items 
                       WHERE deleted_at IS NULL
                       GROUP BY department");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $department_report[] = $row;
    }
}
if ($DEBUG) { echo "<!-- debug: department_report rows=" . count($department_report) . " -->\n"; }

// Fetch expiry report
$result = $conn->query("SELECT item_code, item_name, category, department, expiry_date,
                       DATEDIFF(expiry_date, CURDATE()) as days_until_expiry,
                       CASE 
                           WHEN expiry_date < CURDATE() THEN 'Expired'
                           WHEN DATEDIFF(expiry_date, CURDATE()) <= 30 THEN 'Expiring Soon'
                           ELSE 'Valid'
                       END as status
                       FROM inventory_items 
                       WHERE deleted_at IS NULL AND expiry_date IS NOT NULL
                       ORDER BY expiry_date ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $expiry_report[] = $row;
    }
}
if ($DEBUG) { echo "<!-- debug: expiry_report rows=" . count($expiry_report) . " -->\n"; }

// Fetch low stock items
$result = $conn->query("SELECT item_code, item_name, category, department, quantity, minimum_quantity, unit
                       FROM inventory_items 
                       WHERE deleted_at IS NULL AND quantity <= minimum_quantity
                       ORDER BY quantity ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $low_stock[] = $row;
    }
}
if ($DEBUG) { echo "<!-- debug: low_stock rows=" . count($low_stock) . " -->\n"; }

// Fetch condition report
$result = $conn->query("SELECT condition_status, 
                       COUNT(*) as item_count,
                       SUM(quantity * purchase_price) as total_value
                       FROM inventory_items 
                       WHERE deleted_at IS NULL
                       GROUP BY condition_status");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $condition_report[] = $row;
    }
}
if ($DEBUG) { echo "<!-- debug: condition_report rows=" . count($condition_report) . " -->\n"; }

// MAINTENANCE REPORTS DATA
// Fetch maintenance by type
$result = $conn->query("SELECT maintenance_type, 
                       COUNT(*) as count,
                       SUM(cost) as total_cost,
                       AVG(cost) as avg_cost
                       FROM maintenance_records 
                       WHERE deleted_at IS NULL
                       GROUP BY maintenance_type");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $maintenance_by_type[] = $row;
    }
}
if ($DEBUG) { echo "<!-- debug: maintenance_by_type rows=" . count($maintenance_by_type) . " -->\n"; }

// Fetch maintenance by status
$result = $conn->query("SELECT status, 
                       COUNT(*) as count,
                       SUM(cost) as total_cost
                       FROM maintenance_records 
                       WHERE deleted_at IS NULL
                       GROUP BY status");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $maintenance_by_status[] = $row;
    }
}
if ($DEBUG) { echo "<!-- debug: maintenance_by_status rows=" . count($maintenance_by_status) . " -->\n"; }

// Fetch maintenance by department
$result = $conn->query("SELECT ii.department, 
                       COUNT(mr.maintenance_id) as count,
                       SUM(mr.cost) as total_cost,
                       AVG(mr.cost) as avg_cost
                       FROM maintenance_records mr
                       JOIN inventory_items ii ON mr.item_id = ii.item_id
                       WHERE mr.deleted_at IS NULL
                       GROUP BY ii.department");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $maintenance_by_dept[] = $row;
    }
}
if ($DEBUG) { echo "<!-- debug: maintenance_by_dept rows=" . count($maintenance_by_dept) . " -->\n"; }

// Support export formats: excel (download .xls) or pdf (printable HTML)
$format = isset($_GET['format']) ? $_GET['format'] : (isset($_POST['format']) ? $_POST['format'] : '');
if (strtolower($format) === 'excel') {
    $filename = 'comprehensive_report_' . date('Ymd_His') . '.xls';
    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    // Minimal HTML suitable for Excel
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Comprehensive Report</title></head><body>";

    // Items by Category
    echo '<h3>Items by Category</h3>';
    echo '<table border="1"><tr><th>Category</th><th>Item Count</th><th>Total Quantity</th><th>Total Value (UGX)</th><th>Avg Price (UGX)</th></tr>';
    foreach ($category_report as $row) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['category']) . '</td>';
        echo '<td>' . number_format($row['item_count']) . '</td>';
        echo '<td>' . number_format($row['total_quantity']) . '</td>';
        echo '<td>' . number_format($row['total_value']) . '</td>';
        echo '<td>' . number_format($row['avg_price']) . '</td>';
        echo '</tr>';
    }
    echo '</table>';

    // Items by Department
    echo '<h3>Items by Department</h3>';
    echo '<table border="1"><tr><th>Department</th><th>Item Count</th><th>Total Quantity</th><th>Total Value (UGX)</th><th>Low Stock Items</th></tr>';
    foreach ($department_report as $row) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['department']) . '</td>';
        echo '<td>' . number_format($row['item_count']) . '</td>';
        echo '<td>' . number_format($row['total_quantity']) . '</td>';
        echo '<td>' . number_format($row['total_value']) . '</td>';
        echo '<td>' . number_format($row['low_stock_count']) . '</td>';
        echo '</tr>';
    }
    echo '</table>';

    // Expiry Report
    echo '<h3>Expiry Report</h3>';
    echo '<table border="1"><tr><th>Item Code</th><th>Item Name</th><th>Category</th><th>Department</th><th>Expiry Date</th><th>Days Left</th><th>Status</th></tr>';
    foreach ($expiry_report as $row) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['item_code']) . '</td>';
        echo '<td>' . htmlspecialchars($row['item_name']) . '</td>';
        echo '<td>' . htmlspecialchars($row['category']) . '</td>';
        echo '<td>' . htmlspecialchars($row['department']) . '</td>';
        echo '<td>' . date('M d, Y', strtotime($row['expiry_date'])) . '</td>';
        echo '<td>' . number_format($row['days_until_expiry']) . '</td>';
        echo '<td>' . htmlspecialchars($row['status']) . '</td>';
        echo '</tr>';
    }
    echo '</table>';

    // Low Stock
    echo '<h3>Low Stock Items</h3>';
    echo '<table border="1"><tr><th>Item Code</th><th>Item Name</th><th>Category</th><th>Department</th><th>Current Qty</th><th>Min Qty</th><th>Unit</th></tr>';
    foreach ($low_stock as $row) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['item_code']) . '</td>';
        echo '<td>' . htmlspecialchars($row['item_name']) . '</td>';
        echo '<td>' . htmlspecialchars($row['category']) . '</td>';
        echo '<td>' . htmlspecialchars($row['department']) . '</td>';
        echo '<td>' . number_format($row['quantity']) . '</td>';
        echo '<td>' . number_format($row['minimum_quantity']) . '</td>';
        echo '<td>' . htmlspecialchars($row['unit']) . '</td>';
        echo '</tr>';
    }
    echo '</table>';

    // Condition Report
    echo '<h3>Items by Condition</h3>';
    echo '<table border="1"><tr><th>Condition</th><th>Item Count</th><th>Total Value (UGX)</th></tr>';
    foreach ($condition_report as $row) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['condition_status']) . '</td>';
        echo '<td>' . number_format($row['item_count']) . '</td>';
        echo '<td>' . number_format($row['total_value']) . '</td>';
        echo '</tr>';
    }
    echo '</table>';

    // Maintenance
    echo '<h3>Maintenance by Type</h3>';
    echo '<table border="1"><tr><th>Type</th><th>Count</th><th>Total Cost</th><th>Avg Cost</th></tr>';
    foreach ($maintenance_by_type as $row) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['maintenance_type']) . '</td>';
        echo '<td>' . number_format($row['count']) . '</td>';
        echo '<td>' . number_format($row['total_cost']) . '</td>';
        echo '<td>' . number_format($row['avg_cost']) . '</td>';
        echo '</tr>';
    }
    echo '</table>';

    echo '<h3>Maintenance by Status</h3>';
    echo '<table border="1"><tr><th>Status</th><th>Count</th><th>Total Cost</th></tr>';
    foreach ($maintenance_by_status as $row) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['status']) . '</td>';
        echo '<td>' . number_format($row['count']) . '</td>';
        echo '<td>' . number_format($row['total_cost']) . '</td>';
        echo '</tr>';
    }
    echo '</table>';

    echo '<h3>Maintenance by Department</h3>';
    echo '<table border="1"><tr><th>Department</th><th>Count</th><th>Total Cost</th><th>Avg Cost</th></tr>';
    foreach ($maintenance_by_dept as $row) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($row['department']) . '</td>';
        echo '<td>' . number_format($row['count']) . '</td>';
        echo '<td>' . number_format($row['total_cost']) . '</td>';
        echo '<td>' . number_format($row['avg_cost']) . '</td>';
        echo '</tr>';
    }
    echo '</table>';

    echo '</body></html>';
    closeDBConnection($conn);
    exit;
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>SLIMS - Comprehensive Report</title>
    <style>
        @page { margin: 20mm; }
        body { font-family: Arial, sans-serif; margin: 20px; color: #333; }
        .report-header { display:flex; justify-content:space-between; align-items:center; border-bottom:3px solid #667eea; padding-bottom:15px; }
        .header-left { display:flex; gap:20px; align-items:center; }
        .logo-container { width:100px; height:100px; }
        .logo-container img{ max-width:100%; max-height:100%; object-fit:contain; }
        .header-info h1{ margin:0; color:#667eea; font-size:24px; }
        .header-info h2{ margin:0; font-size:16px; }
        .header-info p{ margin:3px 0; color:#666; font-size:12px; }
        .qr-container img{ width:100px; height:100px; }
        table{ width:100%; border-collapse:collapse; margin-top:12px; }
        th, td{ border:1px solid #ddd; padding:8px; text-align:left; font-size:12px; }
        th{ background:#667eea; color:#fff; }
        tr:nth-child(even){ background:#f8f9fa; }
        .text-right{ text-align:right; }
        .text-center{ text-align:center; }
        .badge{ display:inline-block; padding:4px 8px; border-radius:4px; font-size:11px; }
        .badge-success{ background:#28a745; color:#fff; }
        .badge-warning{ background:#ffc107; color:#000; }
        .badge-danger{ background:#dc3545; color:#fff; }
        .badge-info{ background:#17a2b8; color:#fff; }
        .summary-box{ background:#f8f9fa; padding:12px; border-left:4px solid #667eea; margin-top:15px; }
        .signature-section{ margin-top:30px; display:flex; justify-content:space-between; }
        .signature-box{ width:30%; text-align:center; }
        .signature-line{ border-top:1px solid #000; margin-top:40px; padding-top:6px; }
        .footer{ margin-top:20px; padding-top:12px; border-top:2px solid #ddd; display:flex; justify-content:space-between; color:#666; }
        .page-break{ page-break-before:always; }
        @media print{ body{ -webkit-print-color-adjust:exact; print-color-adjust:exact; } }
    </style>
</head>
<body>

<div class="report-header">
    <div class="header-left">
        <div class="logo-container">
            <img src="<?php echo BASE_URL . getSystemLogo($conn); ?>" alt="Logo">
        </div>
        <div class="header-info">
            <h1>SLIMS</h1>
            <h2>Comprehensive Report</h2>
            <p><strong><?php echo INSTITUTION; ?></strong></p>
            <p><?php echo FACULTY; ?> - <?php echo CAMPUS; ?></p>
            <p>Generated on: <?php echo date('F d, Y H:i:s'); ?></p>
            <p>Generated by: <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
        </div>
    </div>
    <div class="qr-container">
        <?php
        $report_url = BASE_URL . 'admin/reports_new.php';
        $qr_code_url = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . urlencode($report_url);
        ?>
        <img src="<?php echo $qr_code_url; ?>" alt="QR Code">
        <p style="font-size:11px; color:#666; text-align:center;">Scan for verification</p>
    </div>
</div>

<!-- INVENTORY REPORTS -->
<h3 style="margin-top:18px;">Inventory Reports</h3>

<!-- Items by Category -->
<h4 style="margin-top:12px;">1. Items by Category</h4>
<table>
    <thead>
        <tr>
            <th>Category</th>
            <th class="text-right">Item Count</th>
            <th class="text-right">Total Quantity</th>
            <th class="text-right">Total Value (UGX)</th>
            <th class="text-right">Avg Price (UGX)</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($category_report as $row): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['category']); ?></td>
            <td class="text-right"><?php echo number_format($row['item_count']); ?></td>
            <td class="text-right"><?php echo number_format($row['total_quantity']); ?></td>
            <td class="text-right"><?php echo number_format($row['total_value']); ?></td>
            <td class="text-right"><?php echo number_format($row['avg_price']); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Items by Department -->
<h4 style="margin-top:12px;">2. Items by Department</h4>
<table>
    <thead>
        <tr>
            <th>Department</th>
            <th class="text-right">Item Count</th>
            <th class="text-right">Total Quantity</th>
            <th class="text-right">Total Value (UGX)</th>
            <th class="text-center">Low Stock Items</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($department_report as $row): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['department']); ?></td>
            <td class="text-right"><?php echo number_format($row['item_count']); ?></td>
            <td class="text-right"><?php echo number_format($row['total_quantity']); ?></td>
            <td class="text-right"><?php echo number_format($row['total_value']); ?></td>
            <td class="text-center"><?php echo number_format($row['low_stock_count']); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<div class="page-break"></div>

<!-- Expiry Report -->
<h4 style="margin-top:12px;">3. Expiry Report</h4>
<table>
    <thead>
        <tr>
            <th>Item Code</th>
            <th>Item Name</th>
            <th>Category</th>
            <th>Department</th>
            <th>Expiry Date</th>
            <th class="text-center">Days Left</th>
            <th class="text-center">Status</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($expiry_report as $row): ?>
        <tr class="<?php echo $row['status'] == 'Expired' ? 'row-danger' : ($row['status'] == 'Expiring Soon' ? 'row-warning' : ''); ?>">
            <td><?php echo htmlspecialchars($row['item_code']); ?></td>
            <td><?php echo htmlspecialchars($row['item_name']); ?></td>
            <td><?php echo htmlspecialchars($row['category']); ?></td>
            <td><?php echo htmlspecialchars($row['department']); ?></td>
            <td><?php echo date('M d, Y', strtotime($row['expiry_date'])); ?></td>
            <td class="text-center"><?php echo number_format($row['days_until_expiry']); ?></td>
            <td class="text-center">
                <?php $status = $row['status']; ?>
                <span class="badge <?php echo $status == 'Expired' ? 'badge-danger' : ($status == 'Expiring Soon' ? 'badge-warning' : 'badge-success'); ?>">
                    <?php echo $status; ?>
                </span>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Low Stock Items -->
<h4 style="margin-top:12px;">4. Low Stock Items</h4>
<table>
    <thead>
        <tr>
            <th>Item Code</th>
            <th>Item Name</th>
            <th>Category</th>
            <th>Department</th>
            <th class="text-right">Current Qty</th>
            <th class="text-right">Min Qty</th>
            <th>Unit</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($low_stock as $row): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['item_code']); ?></td>
            <td><?php echo htmlspecialchars($row['item_name']); ?></td>
            <td><?php echo htmlspecialchars($row['category']); ?></td>
            <td><?php echo htmlspecialchars($row['department']); ?></td>
            <td class="text-right"><strong><?php echo number_format($row['quantity']); ?></strong></td>
            <td class="text-right"><?php echo number_format($row['minimum_quantity']); ?></td>
            <td><?php echo htmlspecialchars($row['unit']); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Condition Report -->
<h4 style="margin-top:12px;">5. Items by Condition</h4>
<table>
    <thead>
        <tr>
            <th>Condition</th>
            <th class="text-right">Item Count</th>
            <th class="text-right">Total Value (UGX)</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($condition_report as $row): ?>
        <tr>
            <td>
                <?php $cs = $row['condition_status']; ?>
                <span class="badge <?php echo $cs == 'Good' ? 'badge-success' : ($cs == 'Fair' ? 'badge-info' : ($cs == 'Poor' ? 'badge-warning' : 'badge-danger')); ?>">
                    <?php echo htmlspecialchars($cs); ?>
                </span>
            </td>
            <td class="text-right"><?php echo number_format($row['item_count']); ?></td>
            <td class="text-right"><?php echo number_format($row['total_value']); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<div class="page-break"></div>

<!-- MAINTENANCE REPORTS -->
<h3 style="margin-top:18px;">Maintenance Reports</h3>

<!-- Maintenance by Type -->
<h4 style="margin-top:12px;">1. Maintenance by Type</h4>
<table>
    <thead>
        <tr>
            <th>Maintenance Type</th>
            <th class="text-right">Count</th>
            <th class="text-right">Total Cost (UGX)</th>
            <th class="text-right">Avg Cost (UGX)</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($maintenance_by_type as $row): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['maintenance_type']); ?></td>
            <td class="text-right"><?php echo number_format($row['count']); ?></td>
            <td class="text-right"><?php echo number_format($row['total_cost']); ?></td>
            <td class="text-right"><?php echo number_format($row['avg_cost']); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Maintenance by Status -->
<h4 style="margin-top:12px;">2. Maintenance by Status</h4>
<table>
    <thead>
        <tr>
            <th>Status</th>
            <th class="text-right">Count</th>
            <th class="text-right">Total Cost (UGX)</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($maintenance_by_status as $row): ?>
        <tr>
            <td>
                <?php $st = $row['status']; ?>
                <span class="badge <?php echo $st == 'Completed' ? 'badge-success' : ($st == 'In Progress' ? 'badge-warning' : 'badge-info'); ?>">
                    <?php echo htmlspecialchars($st); ?>
                </span>
            </td>
            <td class="text-right"><?php echo number_format($row['count']); ?></td>
            <td class="text-right"><?php echo number_format($row['total_cost']); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Maintenance by Department -->
<h4 style="margin-top:12px;">3. Maintenance Cost by Department</h4>
<table>
    <thead>
        <tr>
            <th>Department</th>
            <th class="text-right">Maintenance Count</th>
            <th class="text-right">Total Cost (UGX)</th>
            <th class="text-right">Avg Cost (UGX)</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($maintenance_by_dept as $row): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['department']); ?></td>
            <td class="text-right"><?php echo number_format($row['count']); ?></td>
            <td class="text-right"><?php echo number_format($row['total_cost']); ?></td>
            <td class="text-right"><?php echo number_format($row['avg_cost']); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>


<div class="summary-box">
    <p><strong>Report Summary:</strong></p>
    <p>• Total Inventory Categories: <?php echo count($category_report); ?></p>
    <p>• Total Departments: <?php echo count($department_report); ?></p>
    <p>• Items with Expiry Dates: <?php echo count($expiry_report); ?></p>
    <p>• Low Stock Items: <?php echo count($low_stock); ?></p>
    <p>• Maintenance Types: <?php echo count($maintenance_by_type); ?></p>
</div>

<!-- Signature Section -->
<div class="signature-section">
    <div class="signature-box">
        <div class="signature-line">
            <strong>Prepared By</strong><br>
            <small><?php echo htmlspecialchars($_SESSION['full_name']); ?></small><br>
            <small><?php echo date('d/m/Y'); ?></small>
        </div>
    </div>
    <div class="signature-box">
        <div class="signature-line">
            <strong>Verified By</strong><br>
            <small>HOD Signature</small><br>
            <small>Date: ___________</small>
        </div>
    </div>
    <div class="signature-box">
        <div class="signature-line">
            <strong>Approved By</strong><br>
            <small>Dean Signature</small><br>
            <small>Date: ___________</small>
        </div>
    </div>
</div>

<div class="footer">
    <div class="footer-left">
        <p><strong><?php echo INSTITUTION; ?></strong></p>
        <p><?php echo FACULTY; ?></p>
        <p><?php echo CAMPUS; ?></p>
        <p>Email: info@busitema.ac.ug</p>
    </div>
    <div class="footer-right">
        <p><strong>SLIMS</strong></p>
        <p>Science Laboratory Inventory</p>
        <p>Management System</p>
        <p>Version 1.0</p>
    </div>
</div>

<script>
    window.onload = function(){
        setTimeout(function(){ window.print(); }, 500);
    }
</script>

</body>
</html>

<?php
closeDBConnection($conn);
?>


