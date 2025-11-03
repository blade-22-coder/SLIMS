<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

requireLogin();
requireRole(['hod', 'admin']);

$conn = getDBConnection();
$hod_department = $_SESSION['department'];

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'issued';

// Build filter SQL
$filter_sql = '';

if ($filter == 'issued') {
    $filter_sql = "AND ri.is_returned = 0 AND ri.quantity_issued IS NOT NULL";
} elseif ($filter == 'returned') {
    $filter_sql = "AND ri.is_returned = 1";
} elseif ($filter == 'overdue') {
    $filter_sql = "AND ri.is_returned = 0 AND ri.expected_return_date < CURDATE() AND ri.quantity_issued IS NOT NULL";
}

// Fetch issued/returned items
$items = array();
$query = "SELECT ri.*, lr.request_code, lr.required_date, lr.purpose,
          ii.item_name, ii.item_code, ii.unit, ii.location, ii.category,
          u.full_name as requester_name, u.email as requester_email,
          issued_by_user.full_name as issued_by_name,
          received_by_user.full_name as received_by_name
          FROM request_items ri
          JOIN lab_requests lr ON ri.request_id = lr.request_id
          JOIN inventory_items ii ON ri.item_id = ii.item_id
          JOIN users u ON lr.requester_id = u.user_id
          LEFT JOIN users issued_by_user ON ri.returned_by = issued_by_user.user_id
          LEFT JOIN users received_by_user ON ri.received_by = received_by_user.user_id
          WHERE lr.department = '$hod_department'
          $filter_sql
          ORDER BY ri.issue_date DESC, ri.expected_return_date ASC";

$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

// Get statistics
$total_issued = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                              JOIN lab_requests lr ON ri.request_id = lr.request_id 
                              WHERE lr.department = '$hod_department' 
                              AND ri.is_returned = 0 AND ri.quantity_issued IS NOT NULL")->fetch_assoc()['count'];

$total_returned = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                                JOIN lab_requests lr ON ri.request_id = lr.request_id 
                                WHERE lr.department = '$hod_department' 
                                AND ri.is_returned = 1")->fetch_assoc()['count'];

$total_overdue = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                               JOIN lab_requests lr ON ri.request_id = lr.request_id 
                               WHERE lr.department = '$hod_department' 
                               AND ri.is_returned = 0 
                               AND ri.expected_return_date < CURDATE() 
                               AND ri.quantity_issued IS NOT NULL")->fetch_assoc()['count'];

// Now include header
$page_title = 'Item Returns';
require_once 'includes/header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-undo text-primary"></i> Item Returns Management</h2>
        <p class="text-muted mb-0">Monitor issued items and returns in <?php echo htmlspecialchars($hod_department); ?> department</p>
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

<!-- Filter Buttons -->
<div class="mb-3">
    <div class="btn-group" role="group">
        <a href="item_returns.php?filter=issued" class="btn btn-sm <?php echo $filter == 'issued' ? 'btn-primary' : 'btn-outline-primary'; ?>">
            <i class="fas fa-box-open"></i> Currently Issued
        </a>
        <a href="item_returns.php?filter=overdue" class="btn btn-sm <?php echo $filter == 'overdue' ? 'btn-warning' : 'btn-outline-warning'; ?>">
            <i class="fas fa-exclamation-triangle"></i> Overdue
        </a>
        <a href="item_returns.php?filter=returned" class="btn btn-sm <?php echo $filter == 'returned' ? 'btn-success' : 'btn-outline-success'; ?>">
            <i class="fas fa-check-circle"></i> Returned
        </a>
        <a href="item_returns.php?filter=all" class="btn btn-sm <?php echo $filter == 'all' ? 'btn-secondary' : 'btn-outline-secondary'; ?>">
            <i class="fas fa-list"></i> All Items
        </a>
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
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header bg-primary text-white">
                                    <h5 class="modal-title"><i class="fas fa-info-circle"></i> Item Return Details</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <!-- Request Information -->
                                    <div class="mb-4">
                                        <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-clipboard-list text-primary"></i> Request Information</h6>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <table class="table table-sm table-borderless">
                                                    <tr>
                                                        <th width="40%">Request Code:</th>
                                                        <td><strong><?php echo htmlspecialchars($item['request_code']); ?></strong></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Requester:</th>
                                                        <td><?php echo htmlspecialchars($item['requester_name']); ?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Email:</th>
                                                        <td><?php echo htmlspecialchars($item['requester_email']); ?></td>
                                                    </tr>
                                                </table>
                                            </div>
                                            <div class="col-md-6">
                                                <table class="table table-sm table-borderless">
                                                    <tr>
                                                        <th width="40%">Required Date:</th>
                                                        <td><?php echo date('M d, Y', strtotime($item['required_date'])); ?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Department:</th>
                                                        <td><?php echo htmlspecialchars($hod_department); ?></td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                        <?php if (!empty($item['purpose'])): ?>
                                        <div class="mt-2">
                                            <strong>Purpose:</strong>
                                            <p class="text-muted mb-0" style="white-space: pre-line;"><?php echo htmlspecialchars($item['purpose']); ?></p>
                                        </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Item Information -->
                                    <div class="mb-4">
                                        <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-box text-primary"></i> Item Information</h6>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <table class="table table-sm table-borderless">
                                                    <tr>
                                                        <th width="40%">Item Name:</th>
                                                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Item Code:</th>
                                                        <td><code><?php echo htmlspecialchars($item['item_code']); ?></code></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Category:</th>
                                                        <td><span class="badge bg-info"><?php echo htmlspecialchars($item['category']); ?></span></td>
                                                    </tr>
                                                </table>
                                            </div>
                                            <div class="col-md-6">
                                                <table class="table table-sm table-borderless">
                                                    <tr>
                                                        <th width="40%">Location:</th>
                                                        <td><?php echo htmlspecialchars($item['location']); ?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Unit:</th>
                                                        <td><?php echo htmlspecialchars($item['unit']); ?></td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Issue & Return Information -->
                                    <div class="mb-3">
                                        <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-exchange-alt text-primary"></i> Issue & Return Information</h6>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="card bg-light">
                                                    <div class="card-body">
                                                        <h6 class="card-title text-primary"><i class="fas fa-arrow-right"></i> Issue Details</h6>
                                                        <table class="table table-sm table-borderless mb-0">
                                                            <tr>
                                                                <th width="50%">Quantity Issued:</th>
                                                                <td><strong><?php echo $item['quantity_issued']; ?> <?php echo htmlspecialchars($item['unit']); ?></strong></td>
                                                            </tr>
                                                            <tr>
                                                                <th>Issue Date:</th>
                                                                <td><?php echo date('M d, Y h:i A', strtotime($item['issue_date'])); ?></td>
                                                            </tr>
                                                            <tr>
                                                                <th>Expected Return:</th>
                                                                <td><?php echo date('M d, Y', strtotime($item['expected_return_date'])); ?></td>
                                                            </tr>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <?php if ($item['is_returned']): ?>
                                                <div class="card bg-light">
                                                    <div class="card-body">
                                                        <h6 class="card-title text-success"><i class="fas fa-arrow-left"></i> Return Details</h6>
                                                        <table class="table table-sm table-borderless mb-0">
                                                            <tr>
                                                                <th width="50%">Quantity Returned:</th>
                                                                <td><strong><?php echo $item['quantity_returned']; ?> <?php echo htmlspecialchars($item['unit']); ?></strong></td>
                                                            </tr>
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
                                                            <?php if (!empty($item['returned_by_name'])): ?>
                                                            <tr>
                                                                <th>Returned By:</th>
                                                                <td><?php echo htmlspecialchars($item['returned_by_name']); ?></td>
                                                            </tr>
                                                            <?php endif; ?>
                                                            <?php if (!empty($item['received_by_name'])): ?>
                                                            <tr>
                                                                <th>Received By:</th>
                                                                <td><?php echo htmlspecialchars($item['received_by_name']); ?></td>
                                                            </tr>
                                                            <?php endif; ?>
                                                        </table>
                                                    </div>
                                                </div>
                                                <?php else: ?>
                                                <div class="card bg-warning bg-opacity-10 border-warning">
                                                    <div class="card-body text-center">
                                                        <i class="fas fa-clock fa-3x text-warning mb-2"></i>
                                                        <h6 class="text-warning">Not Yet Returned</h6>
                                                        <?php if ($is_overdue): ?>
                                                        <p class="text-danger mb-0">
                                                            <i class="fas fa-exclamation-triangle"></i>
                                                            <strong><?php echo $days_overdue; ?> days overdue!</strong>
                                                        </p>
                                                        <?php else: ?>
                                                        <p class="text-muted mb-0">
                                                            <?php 
                                                            $days_remaining = floor((strtotime($item['expected_return_date']) - time()) / 86400);
                                                            echo $days_remaining > 0 ? "$days_remaining days remaining" : "Due today";
                                                            ?>
                                                        </p>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <?php if ($item['is_returned'] && !empty($item['return_remarks'])): ?>
                                        <div class="mt-3">
                                            <div class="alert alert-info mb-0">
                                                <strong><i class="fas fa-comment"></i> Return Remarks:</strong>
                                                <p class="mb-0 mt-2"><?php echo nl2br(htmlspecialchars($item['return_remarks'])); ?></p>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                        <i class="fas fa-times"></i> Close
                                    </button>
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
    window.open('returns_export_pdf.php?filter=<?php echo $filter; ?>', '_blank');
};

window.exportReturnsExcel = function() {
    let csv = [];
    csv.push('SLIMS - Science Laboratory Inventory Management System');
    csv.push('<?php echo INSTITUTION; ?> - <?php echo FACULTY; ?>');
    csv.push('');
    csv.push('Item Returns Report - <?php echo $hod_department; ?> Department');
    csv.push('Filter: <?php echo ucfirst($filter); ?>');
    csv.push('Generated: <?php echo date("F d, Y h:i A"); ?>');
    csv.push('Prepared By: <?php echo htmlspecialchars($_SESSION['full_name']); ?>');
    csv.push('');
    
    const headers = ['Request Code', 'Item Code', 'Item Name', 'Requester', 'Qty Issued', 'Issue Date', 'Expected Return', 'Actual Return', 'Qty Returned', 'Condition', 'Status', 'Remarks'];
    csv.push(headers.join(','));
    
    <?php foreach ($items as $item): ?>
    csv.push([
        '<?php echo addslashes($item['request_code']); ?>',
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
    link.setAttribute('download', 'item_returns_<?php echo $hod_department; ?>_<?php echo date("Y-m-d"); ?>.csv');
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};

// Initialize DataTable
$(document).ready(function() {
    $('#returnsTable').DataTable({
        order: [[4, 'desc']],
        pageLength: 25
    });
});
</script>

<?php 
closeDBConnection($conn);
require_once 'includes/footer.php'; 
?>
