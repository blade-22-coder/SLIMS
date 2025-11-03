<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

requireLogin();
requireRole(['technician', 'admin']);

$conn = getDBConnection();
$tech_department = $_SESSION['department'];

// Handle filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$filter_sql = '';
$filter_title = 'All Items';

if ($filter == 'expiring') {
    $filter_sql = " AND expiry_date IS NOT NULL AND DATEDIFF(expiry_date, CURDATE()) <= 30 AND DATEDIFF(expiry_date, CURDATE()) >= 0";
    $filter_title = 'Items Expiring Soon';
} elseif ($filter == 'low_stock') {
    $filter_sql = " AND quantity <= minimum_quantity";
    $filter_title = 'Low Stock Items';
}

// Fetch items
$items = array();
$result = $conn->query("SELECT * FROM inventory_items WHERE deleted_at IS NULL AND department = '$tech_department' $filter_sql ORDER BY item_name ASC");
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

// Get system logo path
$logo_path = getSystemLogo($conn);
$full_logo_path = '../' . $logo_path;

// Generate QR code data (URL to this report)
$report_url = BASE_URL . 'technician/inventory.php?filter=' . $filter;
$qr_code_url = 'https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=' . urlencode($report_url);

closeDBConnection($conn);

// Set headers for PDF download
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Inventory Report - <?php echo $tech_department; ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 20px;
        }
        .header {
            position: relative;
            margin-bottom: 30px;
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
            font-size: 24px;
            color: #333;
            font-weight: bold;
        }
        .header h2 {
            margin: 5px 0;
            font-size: 18px;
            color: #667eea;
            font-weight: bold;
        }
        .header p {
            margin: 3px 0;
            color: #666;
            font-size: 11px;
        }
        .info {
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th {
            background-color: #667eea;
            color: white;
            padding: 10px;
            text-align: left;
            font-weight: bold;
        }
        td {
            padding: 8px;
            border-bottom: 1px solid #ddd;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        .badge {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
        }
        .badge-danger {
            background-color: #dc3545;
            color: white;
        }
        .badge-warning {
            background-color: #ffc107;
            color: #000;
        }
        .badge-success {
            background-color: #28a745;
            color: white;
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
            font-size: 11px;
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
            <h2>Inventory Report - <?php echo $tech_department; ?> Department</h2>
            <p><?php echo $filter_title; ?></p>
            <p>Generated: <?php echo date('F d, Y h:i A'); ?></p>
        </div>
        
        <div class="qr-code">
            <img src="<?php echo $qr_code_url; ?>" alt="QR Code">
        </div>
    </div>
    
    <div class="info">
        <strong>Total Items:</strong> <?php echo count($items); ?><br>
        <strong>Department:</strong> <?php echo $tech_department; ?><br>
        <strong>Report Type:</strong> <?php echo $filter_title; ?>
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
            </tr>
        </thead>
        <tbody>
            <?php if (empty($items)): ?>
                <tr>
                    <td colspan="8" style="text-align: center; padding: 20px;">No items found</td>
                </tr>
            <?php else: ?>
                <?php 
                foreach ($items as $item): 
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
                    <td>
                        <?php if ($item['quantity'] <= $item['minimum_quantity']): ?>
                            <span class="badge badge-danger"><?php echo $item['quantity']; ?></span>
                        <?php else: ?>
                            <?php echo $item['quantity']; ?>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($item['unit']); ?></td>
                    <td>
                        <?php if (!empty($item['expiry_date']) && $item['expiry_date'] != '0000-00-00'): ?>
                            <?php echo date('M d, Y', strtotime($item['expiry_date'])); ?>
                            <?php if ($is_expiring): ?>
                                <br><span class="badge <?php echo $days_to_expiry <= 7 ? 'badge-danger' : 'badge-warning'; ?>">
                                    <?php echo $days_to_expiry; ?> days
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($item['location']); ?></td>
                    <td>
                        <span class="badge badge-<?php echo $item['condition_status'] == 'Good' ? 'success' : 'warning'; ?>">
                            <?php echo htmlspecialchars($item['condition_status']); ?>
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
                Verified By: Head of Department<br>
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
