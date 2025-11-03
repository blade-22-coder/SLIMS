<?php
$page_title = 'Department Reports';
require_once 'includes/header.php';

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
$result = $conn->query("SELECT * FROM inventory_items WHERE deleted_at IS NULL AND department = '$tech_department' AND quantity <= minimum_quantity ORDER BY quantity ASC LIMIT 10");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $low_stock_items[] = $row;
    }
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

// Transaction summary (last 30 days)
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
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-chart-bar text-primary"></i> Department Reports</h2>
        <p class="text-muted mb-0"><?php echo htmlspecialchars($tech_department); ?> Department Statistics</p>
    </div>
    <div>
        <button onclick="printReport()" class="btn btn-secondary">
            <i class="fas fa-print"></i> Print
        </button>
        <button onclick="exportToPDF()" class="btn btn-danger">
            <i class="fas fa-file-pdf"></i> Export PDF
        </button>
        <button onclick="exportToExcel()" class="btn btn-success">
            <i class="fas fa-file-excel"></i> Export Excel
        </button>
    </div>
</div>

<!-- Inventory by Category -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-boxes"></i> Inventory by Category</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th class="text-end">Item Count</th>
                        <th class="text-end">Total Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inventory_stats as $row): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($row['category']); ?></strong></td>
                        <td class="text-end"><?php echo number_format($row['count']); ?></td>
                        <td class="text-end"><?php echo number_format($row['total_qty']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Request Statistics -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-clipboard-list"></i> Request Statistics</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th class="text-end">Count</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($request_stats as $status => $count): ?>
                    <tr>
                        <td>
                            <span class="badge <?php echo getStatusBadgeClass($status); ?>">
                                <?php echo htmlspecialchars($status); ?>
                            </span>
                        </td>
                        <td class="text-end"><strong><?php echo $count; ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Maintenance Statistics -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-wrench"></i> Maintenance Statistics</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th class="text-end">Count</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($maintenance_stats as $status => $count): ?>
                    <tr>
                        <td>
                            <span class="badge <?php echo getStatusBadgeClass($status); ?>">
                                <?php echo htmlspecialchars($status); ?>
                            </span>
                        </td>
                        <td class="text-end"><strong><?php echo $count; ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Transaction Summary (Last 30 Days) -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-exchange-alt"></i> Transaction Summary (Last 30 Days)</h5>
    </div>
    <div class="card-body">
        <?php if (count($transaction_summary) > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Transaction Type</th>
                        <th class="text-end">Number of Transactions</th>
                        <th class="text-end">Total Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transaction_summary as $trans): ?>
                    <tr>
                        <td>
                            <span class="badge bg-<?php echo $trans['transaction_type'] == 'In' ? 'success' : 'warning'; ?>">
                                <?php echo htmlspecialchars($trans['transaction_type']); ?>
                            </span>
                        </td>
                        <td class="text-end"><?php echo $trans['count']; ?></td>
                        <td class="text-end"><?php echo $trans['total_qty']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="text-muted mb-0">No transactions in the last 30 days.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Expiring Items -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-calendar-times text-danger"></i> Items Expiring Soon (Next 30 Days)</h5>
    </div>
    <div class="card-body">
        <?php if (count($expiring_items) > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Serial Number</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Expiry Date</th>
                        <th>Days Left</th>
                        <th>Quantity</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($expiring_items as $item): 
                        $days_left = floor((strtotime($item['expiry_date']) - time()) / 86400);
                        $badge_class = $days_left <= 7 ? 'bg-danger' : ($days_left <= 14 ? 'bg-warning text-dark' : 'bg-info');
                    ?>
                    <tr>
                        <td><strong><code><?php echo htmlspecialchars($item['serial_number']); ?></code></strong></td>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td><?php echo htmlspecialchars($item['category']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($item['expiry_date'])); ?></td>
                        <td>
                            <span class="badge <?php echo $badge_class; ?>">
                                <?php echo $days_left; ?> days
                            </span>
                        </td>
                        <td><?php echo $item['quantity']; ?> <?php echo htmlspecialchars($item['unit']); ?></td>
                        <td>
                            <?php if ($days_left <= 7): ?>
                                <span class="badge bg-danger">Critical</span>
                            <?php elseif ($days_left <= 14): ?>
                                <span class="badge bg-warning text-dark">Warning</span>
                            <?php else: ?>
                                <span class="badge bg-info">Monitor</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="text-muted mb-0">No items expiring in the next 30 days.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Low Stock Alert -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-exclamation-triangle text-warning"></i> Low Stock Items</h5>
    </div>
    <div class="card-body">
        <?php if (count($low_stock_items) > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Serial Number</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th class="text-end">Current Qty</th>
                        <th class="text-end">Min Qty</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($low_stock_items as $item): ?>
                    <tr>
                        <td><strong><code><?php echo htmlspecialchars($item['serial_number']); ?></code></strong></td>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td><?php echo htmlspecialchars($item['category']); ?></td>
                        <td class="text-end">
                            <span class="badge bg-danger"><?php echo $item['quantity']; ?></span>
                        </td>
                        <td class="text-end"><?php echo $item['minimum_quantity']; ?></td>
                        <td>
                            <span class="badge bg-warning">Low Stock</span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="text-muted mb-0">No low stock items at the moment.</p>
        <?php endif; ?>
    </div>
</div>

<script>
function printReport() {
    window.print();
}

function exportToPDF() {
    window.open('reports_export_pdf.php', '_blank');
}

function exportToExcel() {
    // Get all tables
    let csv = [];
    
    // Add header
    csv.push('SLIMS - Science Laboratory Inventory Management System');
    csv.push('<?php echo INSTITUTION; ?> - <?php echo FACULTY; ?>');
    csv.push('');
    csv.push('Department Report - <?php echo $tech_department; ?> Department');
    csv.push('Generated: <?php echo date("F d, Y h:i A"); ?>');
    csv.push('Prepared By: <?php echo htmlspecialchars($_SESSION['full_name']); ?>');
    csv.push('');
    
    // Get all tables on the page
    const tables = document.querySelectorAll('table');
    const sectionTitles = [
        'Inventory by Category',
        'Request Statistics',
        'Maintenance Statistics',
        'Transaction Summary (Last 30 Days)',
        'Items Expiring Soon (Next 30 Days)',
        'Low Stock Items'
    ];
    
    tables.forEach((table, index) => {
        if (index < sectionTitles.length) {
            csv.push('');
            csv.push(sectionTitles[index]);
            
            const rows = table.querySelectorAll('tr');
            rows.forEach(row => {
                const cols = row.querySelectorAll('td, th');
                const csvRow = [];
                cols.forEach(col => {
                    // Remove extra whitespace and badges
                    let text = col.innerText.trim().replace(/\s+/g, ' ');
                    csvRow.push('"' + text.replace(/"/g, '""') + '"');
                });
                if (csvRow.length > 0) {
                    csv.push(csvRow.join(','));
                }
            });
        }
    });
    
    // Add signature section
    csv.push('');
    csv.push('');
    csv.push('Signatures:');
    csv.push('');
    csv.push('Prepared By: Lab Technician,Name: <?php echo htmlspecialchars($_SESSION['full_name']); ?>,Date: <?php echo date("F d, Y"); ?>');
    csv.push('Reviewed By: Head of Department,Name: _______________________,Date: _______________________');
    csv.push('Approved By: Dean/Director,Name: _______________________,Date: _______________________');
    csv.push('');
    csv.push('SLIMS - Science Laboratory Inventory Management System');
    csv.push('<?php echo INSTITUTION; ?> - <?php echo FACULTY; ?> - <?php echo CAMPUS; ?>');
    
    // Download CSV
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', 'department_report_<?php echo $tech_department; ?>_<?php echo date("Y-m-d"); ?>.csv');
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>

<style>
@media print {
    .btn, .topbar, .sidebar {
        display: none !important;
    }
    .main-content {
        margin-left: 0 !important;
        padding: 20px !important;
    }
    .card {
        break-inside: avoid;
        page-break-inside: avoid;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>
