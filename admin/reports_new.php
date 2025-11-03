<?php
$page_title = 'Comprehensive Reports';
require_once 'includes/header.php';

$conn = getDBConnection();

// Add print styles
$extra_css = "
<style>
@media print {
    .sidebar, .topbar, .btn, .nav-tabs, .alert {
        display: none !important;
    }
    .main-content {
        margin-left: 0 !important;
        padding: 0 !important;
    }
}
</style>
";

// INVENTORY REPORTS DATA
$category_report = array();
$result = $conn->query("SELECT category, COUNT(*) as item_count, SUM(quantity) as total_quantity, 
                       SUM(quantity * purchase_price) as total_value, AVG(purchase_price) as avg_price
                       FROM inventory_items WHERE deleted_at IS NULL GROUP BY category");
while ($row = $result->fetch_assoc()) {
    $category_report[] = $row;
}

$department_report = array();
$result = $conn->query("SELECT department, COUNT(*) as item_count, SUM(quantity) as total_quantity,
                       SUM(quantity * purchase_price) as total_value,
                       SUM(CASE WHEN quantity <= minimum_quantity THEN 1 ELSE 0 END) as low_stock_count
                       FROM inventory_items WHERE deleted_at IS NULL GROUP BY department");
while ($row = $result->fetch_assoc()) {
    $department_report[] = $row;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-chart-line text-primary"></i> Comprehensive Reports</h2>
        <p class="text-muted mb-0">Detailed inventory and maintenance reports</p>
    </div>
    <div>
        <button class="btn btn-success" onclick="window.print()">
            <i class="fas fa-print"></i> Print Report
        </button>
        <button class="btn btn-primary" onclick="exportToPDF()">
            <i class="fas fa-file-pdf"></i> Save as PDF
        </button>
        <button class="btn btn-info" onclick="exportToExcel()">
            <i class="fas fa-file-excel"></i> Export Excel
        </button>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-tags"></i> Items by Category</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Category</th>
                        <th class="text-end">Item Count</th>
                        <th class="text-end">Total Quantity</th>
                        <th class="text-end">Total Value (UGX)</th>
                        <th class="text-end">Avg Price (UGX)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($category_report as $row): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($row['category']); ?></strong></td>
                        <td class="text-end"><?php echo number_format($row['item_count']); ?></td>
                        <td class="text-end"><?php echo number_format($row['total_quantity']); ?></td>
                        <td class="text-end"><?php echo number_format(isset($row['total_value']) ? $row['total_value'] : 0); ?></td>
                        <td class="text-end"><?php echo number_format(isset($row['avg_price']) ? $row['avg_price'] : 0); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-building"></i> Items by Department</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Department</th>
                        <th class="text-end">Item Count</th>
                        <th class="text-end">Total Quantity</th>
                        <th class="text-end">Total Value (UGX)</th>
                        <th class="text-center">Low Stock Items</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($department_report as $row): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($row['department']); ?></strong></td>
                        <td class="text-end"><?php echo number_format($row['item_count']); ?></td>
                        <td class="text-end"><?php echo number_format($row['total_quantity']); ?></td>
                        <td class="text-end"><?php echo number_format(isset($row['total_value']) ? $row['total_value'] : 0); ?></td>
                        <td class="text-center">
                            <?php if ($row['low_stock_count'] > 0): ?>
                                <span class="badge bg-warning"><?php echo $row['low_stock_count']; ?></span>
                            <?php else: ?>
                                <span class="badge bg-success">0</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function exportToPDF() {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'export_comprehensive_pdf.php';
    form.target = '_blank';
    
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'export';
    input.value = 'comprehensive';
    form.appendChild(input);
    
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

function exportToExcel() {
    const tables = document.querySelectorAll('table');
    let csv = array();
    
    tables.forEach(table => {
        const rows = table.querySelectorAll('tr');
        rows.forEach(row => {
            const cols = row.querySelectorAll('td, th');
            const csvRow = array();
            cols.forEach(col => {
                csvRow.push('"' + col.innerText.replace(/"/g, '""') + '"');
            });
            csv.push(csvRow.join(','));
        });
        csv.push('');
    });
    
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'comprehensive_report_' + new Date().getTime() + '.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
}
</script>

<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>