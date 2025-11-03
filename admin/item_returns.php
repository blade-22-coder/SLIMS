<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

requireLogin();
requireRole(['admin']);

$conn = getDBConnection();

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'issued';
$department_filter = isset($_GET['department']) ? $_GET['department'] : 'all';

// Fetch all departments for filter
$departments = array();
$result = $conn->query("SELECT DISTINCT department FROM inventory_items WHERE deleted_at IS NULL ORDER BY department");
while ($row = $result->fetch_assoc()) {
    $departments[] = $row['department'];
}

// Build filter SQL
$filter_sql = '';
$dept_sql = '';

if ($filter == 'issued') {
    $filter_sql = "AND ri.is_returned = 0 AND ri.quantity_issued IS NOT NULL";
} elseif ($filter == 'returned') {
    $filter_sql = "AND ri.is_returned = 1";
} elseif ($filter == 'overdue') {
    $filter_sql = "AND ri.is_returned = 0 AND ri.expected_return_date < CURDATE() AND ri.quantity_issued IS NOT NULL";
}

if ($department_filter != 'all') {
    $dept_sql = "AND lr.department = '" . $conn->real_escape_string($department_filter) . "'";
}

// Fetch issued/returned items
$items = array();
$query = "SELECT ri.*, lr.request_code, lr.required_date, lr.department,
          ii.item_name, ii.item_code, ii.unit,
          u.full_name as requester_name
          FROM request_items ri
          JOIN lab_requests lr ON ri.request_id = lr.request_id
          JOIN inventory_items ii ON ri.item_id = ii.item_id
          JOIN users u ON lr.requester_id = u.user_id
          WHERE 1=1
          $filter_sql
          $dept_sql
          ORDER BY ri.issue_date DESC, ri.expected_return_date ASC";

$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

// Get statistics
$total_issued = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                              JOIN lab_requests lr ON ri.request_id = lr.request_id 
                              WHERE ri.is_returned = 0 AND ri.quantity_issued IS NOT NULL")->fetch_assoc()['count'];

$total_returned = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                                JOIN lab_requests lr ON ri.request_id = lr.request_id 
                                WHERE ri.is_returned = 1")->fetch_assoc()['count'];

$total_overdue = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                               JOIN lab_requests lr ON ri.request_id = lr.request_id 
                               WHERE ri.is_returned = 0 
                               AND ri.expected_return_date < CURDATE() 
                               AND ri.quantity_issued IS NOT NULL")->fetch_assoc()['count'];

// Now include header
$page_title = 'Item Returns - All Departments';
require_once 'includes/header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-undo text-primary"></i> Item Returns Management (All Departments)</h2>
        <p class="text-muted mb-0">Monitor issued items and returns across all departments</p>
    </div>
    <div>
        <button type="button" onclick="exportReturnsPDF()" class="btn btn-danger btn-sm">
            <i class="fas fa-file-pdf"></i> Export PDF
        </button>
        <button type="button" onclick="exportReturnsExcel()" class="btn btn-success btn-sm">
            <i class="fas fa-file-excel"></i> Export Excel
        </button>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card stat-card" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
            <i class="fas fa-box-open stat-icon"></i>
            <div class="stat-value"><?php echo $total_issued; ?></div>
            <div class="stat-label">Currently Issued</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
            <i class="fas fa-check-circle stat-icon"></i>
            <div class="stat-value"><?php echo $total_returned; ?></div>
            <div class="stat-label">Total Returned</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card" style="background: linear-gradient(135deg, #fa709a, #fee140);">
            <i class="fas fa-exclamation-triangle stat-icon"></i>
            <div class="stat-value"><?php echo $total_overdue; ?></div>
            <div class="stat-label">Overdue Returns</div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <label class="form-label">Filter by Status:</label>
                <div class="btn-group" role="group">
                    <a href="?filter=issued&department=<?php echo $department_filter; ?>" 
                       class="btn btn-sm <?php echo $filter == 'issued' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                        <i class="fas fa-box-open"></i> Currently Issued
                    </a>
                    <a href="?filter=overdue&department=<?php echo $department_filter; ?>" 
                       class="btn btn-sm <?php echo $filter == 'overdue' ? 'btn-warning' : 'btn-outline-warning'; ?>">
                        <i class="fas fa-exclamation-triangle"></i> Overdue
                    </a>
                    <a href="?filter=returned&department=<?php echo $department_filter; ?>" 
                       class="btn btn-sm <?php echo $filter == 'returned' ? 'btn-success' : 'btn-outline-success'; ?>">
                        <i class="fas fa-check-circle"></i> Returned
                    </a>
                    <a href="?filter=all&department=<?php echo $department_filter; ?>" 
                       class="btn btn-sm <?php echo $filter == 'all' ? 'btn-secondary' : 'btn-outline-secondary'; ?>">
                        <i class="fas fa-list"></i> All Items
                    </a>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Filter by Department:</label>
                <select class="form-select" onchange="window.location.href='?filter=<?php echo $filter; ?>&department=' + this.value">
                    <option value="all" <?php echo $department_filter == 'all' ? 'selected' : ''; ?>>All Departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo htmlspecialchars($dept); ?>" 
                                <?php echo $department_filter == $dept ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($dept); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Items Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-list"></i> 
            <?php 
            if ($filter == 'issued') echo 'Currently Issued Items';
            elseif ($filter == 'overdue') echo 'Overdue Returns';
            elseif ($filter == 'returned') echo 'Returned Items';
            else echo 'All Items';
            ?>
            <?php if ($department_filter != 'all'): ?>
                - <?php echo htmlspecialchars($department_filter); ?> Department
            <?php endif; ?>
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($items)): ?>
            <p class="text-muted text-center py-4">No items found</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover" id="returnsTable">
                <thead>
                    <tr>
                        <th>Request Code</th>
                        <th>Department</th>
                        <th>Item</th>
                        <th>Requester</th>
                        <th>Qty Issued</th>
                        <th>Issue Date</th>
                        <th>Expected Return</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): 
                        $is_overdue = !$item['is_returned'] && strtotime($item['expected_return_date']) < time();
                        $days_overdue = $is_overdue ? floor((time() - strtotime($item['expected_return_date'])) / 86400) : 0;
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($item['request_code']); ?></strong></td>
                        <td><span class="badge bg-info"><?php echo htmlspecialchars($item['department']); ?></span></td>
                        <td>
                            <?php echo htmlspecialchars($item['item_name']); ?><br>
                            <small class="text-muted"><?php echo htmlspecialchars($item['item_code']); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($item['requester_name']); ?></td>
                        <td><?php echo $item['quantity_issued']; ?> <?php echo htmlspecialchars($item['unit']); ?></td>
                        <td><?php echo $item['issue_date'] ? date('M d, Y', strtotime($item['issue_date'])) : 'N/A'; ?></td>
                        <td>
                            <?php echo $item['expected_return_date'] ? date('M d, Y', strtotime($item['expected_return_date'])) : 'N/A'; ?>
                            <?php if ($is_overdue): ?>
                                <br><span class="badge bg-danger"><?php echo $days_overdue; ?> days overdue</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($item['is_returned']): ?>
                                <span class="badge bg-success">Returned</span><br>
                                <small><?php echo date('M d, Y', strtotime($item['actual_return_date'])); ?></small><br>
                                <span class="badge bg-<?php echo $item['return_condition'] == 'Good' ? 'success' : ($item['return_condition'] == 'Lost' ? 'danger' : 'warning'); ?>">
                                    <?php echo $item['return_condition']; ?>
                                </span>
                            <?php else: ?>
                                <span class="badge bg-<?php echo $is_overdue ? 'danger' : 'warning'; ?>">
                                    <?php echo $is_overdue ? 'Overdue' : 'Issued'; ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $item['request_item_id']; ?>">
                                <i class="fas fa-eye"></i> View Details
                            </button>
                        </td>
                    </tr>
                    
                    <!-- View Details Modal -->
                    <div class="modal fade" id="viewModal<?php echo $item['request_item_id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Return Details</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <table class="table table-sm">
                                        <tr>
                                            <th>Department:</th>
                                            <td><?php echo htmlspecialchars($item['department']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Item:</th>
                                            <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Requester:</th>
                                            <td><?php echo htmlspecialchars($item['requester_name']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Qty Issued:</th>
                                            <td><?php echo $item['quantity_issued']; ?> <?php echo htmlspecialchars($item['unit']); ?></td>
                                        </tr>
                                        <?php if ($item['is_returned']): ?>
                                        <tr>
                                            <th>Qty Returned:</th>
                                            <td><?php echo $item['quantity_returned']; ?> <?php echo htmlspecialchars($item['unit']); ?></td>
                                        </tr>
                                        <?php endif; ?>
                                        <tr>
                                            <th>Issue Date:</th>
                                            <td><?php echo date('M d, Y h:i A', strtotime($item['issue_date'])); ?></td>
                                        </tr>
                                        <?php if ($item['is_returned']): ?>
                                        <tr>
                                            <th>Return Date:</th>
                                            <td><?php echo date('M d, Y h:i A', strtotime($item['actual_return_date'])); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Condition:</th>
                                            <td>
                                                <span class="badge bg-<?php echo $item['return_condition'] == 'Good' ? 'success' : ($item['return_condition'] == 'Lost' ? 'danger' : 'warning'); ?>">
                                                    <?php echo $item['return_condition']; ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php if ($item['return_remarks']): ?>
                                        <tr>
                                            <th>Remarks:</th>
                                            <td><?php echo nl2br(htmlspecialchars($item['return_remarks'])); ?></td>
                                        </tr>
                                        <?php endif; ?>
                                        <?php endif; ?>
                                    </table>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Define export functions first
window.exportReturnsPDF = function() {
    window.open('returns_export_pdf.php?filter=<?php echo $filter; ?>&department=<?php echo $department_filter; ?>', '_blank');
};

window.exportReturnsExcel = function() {
    let csv = [];
    csv.push('SLIMS - Science Laboratory Inventory Management System');
    csv.push('<?php echo INSTITUTION; ?> - <?php echo FACULTY; ?>');
    csv.push('');
    csv.push('Item Returns Report - All Departments');
    csv.push('Filter: <?php echo ucfirst($filter); ?>');
    csv.push('Department: <?php echo $department_filter == "all" ? "All Departments" : $department_filter; ?>');
    csv.push('Generated: <?php echo date("F d, Y h:i A"); ?>');
    csv.push('Prepared By: <?php echo htmlspecialchars($_SESSION['full_name']); ?>');
    csv.push('');
    
    const headers = ['Request Code', 'Department', 'Item Code', 'Item Name', 'Requester', 'Qty Issued', 'Issue Date', 'Expected Return', 'Actual Return', 'Qty Returned', 'Condition', 'Status', 'Remarks'];
    csv.push(headers.join(','));
    
    <?php foreach ($items as $item): ?>
    csv.push([
        '<?php echo addslashes($item['request_code']); ?>',
        '<?php echo addslashes($item['department']); ?>',
        '<?php echo addslashes($item['item_code']); ?>',
        '<?php echo addslashes($item['item_name']); ?>',
        '<?php echo addslashes($item['requester_name']); ?>',
        '<?php echo $item['quantity_issued']; ?>',
        '<?php echo $item['issue_date'] ? date('Y-m-d', strtotime($item['issue_date'])) : 'N/A'; ?>',
        '<?php echo $item['expected_return_date'] ? date('Y-m-d', strtotime($item['expected_return_date'])) : 'N/A'; ?>',
        '<?php echo $item['actual_return_date'] ? date('Y-m-d', strtotime($item['actual_return_date'])) : 'N/A'; ?>',
        '<?php echo isset($item['quantity_returned']) ? $item['quantity_returned'] : 0; ?>',
        '<?php echo isset($item['return_condition']) ? $item['return_condition'] : 'N/A'; ?>',
        '<?php echo $item['is_returned'] ? 'Returned' : 'Issued'; ?>',
        '<?php echo isset($item['return_remarks']) ? addslashes($item['return_remarks']) : ''; ?>'
    ].map(cell => '"' + cell + '"').join(','));
    <?php endforeach; ?>
    
    csv.push('');
    csv.push('');
    csv.push('Summary:');
    csv.push('Currently Issued,<?php echo $total_issued; ?>');
    csv.push('Total Returned,<?php echo $total_returned; ?>');
    csv.push('Overdue Returns,<?php echo $total_overdue; ?>');
    csv.push('');
    csv.push('SLIMS - Science Laboratory Inventory Management System');
    csv.push('<?php echo INSTITUTION; ?> - <?php echo FACULTY; ?> - <?php echo CAMPUS; ?>');
    
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', 'admin_item_returns_<?php echo date("Y-m-d"); ?>.csv');
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};

// Initialize DataTable
$(document).ready(function() {
    $('#returnsTable').DataTable({
        order: [[5, 'desc']],
        pageLength: 25
    });
});
</script>

<?php 
closeDBConnection($conn);
require_once 'includes/footer.php'; 
?>
