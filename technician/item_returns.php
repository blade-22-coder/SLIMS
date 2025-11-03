<?php
session_start();
require_once '../config/config.php';
require_once '../config/database.php';

requireLogin();
requireRole(['technician', 'admin']);

$conn = getDBConnection();
$tech_department = $_SESSION['department'];

// Handle return processing
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_return'])) {
    $request_item_id = intval($_POST['request_item_id']);
    $quantity_returned = intval($_POST['quantity_returned']);
    $return_condition = sanitizeInput($_POST['return_condition']);
    $return_remarks = sanitizeInput($_POST['return_remarks']);
    $item_id = intval($_POST['item_id']);
    $quantity_issued = intval($_POST['quantity_issued']);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Update request_items table
        $stmt = $conn->prepare("UPDATE request_items SET 
                                quantity_returned = ?, 
                                actual_return_date = NOW(), 
                                return_condition = ?, 
                                return_remarks = ?,
                                received_by = ?,
                                is_returned = 1
                                WHERE request_item_id = ?");
        $stmt->bind_param("issii", $quantity_returned, $return_condition, $return_remarks, $_SESSION['user_id'], $request_item_id);
        $stmt->execute();
        $stmt->close();
        
        // Update inventory based on condition
        if ($return_condition == 'Good' || $return_condition == 'Fair') {
            // Add back to inventory
            $stmt = $conn->prepare("UPDATE inventory_items SET quantity = quantity + ? WHERE item_id = ?");
            $stmt->bind_param("ii", $quantity_returned, $item_id);
            $stmt->execute();
            $stmt->close();
        } elseif ($return_condition == 'Poor' || $return_condition == 'Damaged') {
            // Add back but update condition
            $stmt = $conn->prepare("UPDATE inventory_items SET quantity = quantity + ?, condition_status = 'Poor' WHERE item_id = ?");
            $stmt->bind_param("ii", $quantity_returned, $item_id);
            $stmt->execute();
            $stmt->close();
        }
        // If Lost, don't add back to inventory
        
        // Record transaction
        $transaction_type = 'Return';
        $stmt = $conn->prepare("SELECT quantity FROM inventory_items WHERE item_id = ?");
        $stmt->bind_param("i", $item_id);
        $stmt->execute();
        $current_qty = $stmt->get_result()->fetch_assoc()['quantity'];
        $stmt->close();
        
        $previous_qty = $current_qty - $quantity_returned;
        $new_qty = $current_qty;
        
        $stmt = $conn->prepare("INSERT INTO inventory_transactions 
                                (item_id, transaction_type, quantity, previous_quantity, new_quantity, reference_type, reference_id, performed_by, remarks) 
                                VALUES (?, ?, ?, ?, ?, 'Return', ?, ?, ?)");
        $stmt->bind_param("isiiiis", $item_id, $transaction_type, $quantity_returned, $previous_qty, $new_qty, $request_item_id, $_SESSION['user_id'], $return_remarks);
        $stmt->execute();
        $stmt->close();
        
        // Log activity
        logActivity($conn, $_SESSION['user_id'], 'Process Item Return', "Returned $quantity_returned items (Condition: $return_condition)");
        
        // Commit transaction
        $conn->commit();
        $_SESSION['success'] = 'Items returned successfully!';
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = 'Failed to process return: ' . $e->getMessage();
    }
    
    header('Location: item_returns.php');
    exit();
}

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'issued';

// Fetch issued/returned items
$items = array();
$filter_sql = '';

if ($filter == 'issued') {
    $filter_sql = "AND ri.is_returned = 0 AND ri.quantity_issued IS NOT NULL";
} elseif ($filter == 'returned') {
    $filter_sql = "AND ri.is_returned = 1";
} elseif ($filter == 'overdue') {
    $filter_sql = "AND ri.is_returned = 0 AND ri.expected_return_date < CURDATE() AND ri.quantity_issued IS NOT NULL";
}

$query = "SELECT ri.*, lr.request_code, lr.required_date, lr.expected_return_date as req_return_date,
          ii.item_name, ii.item_code, ii.unit,
          u.full_name as requester_name
          FROM request_items ri
          JOIN lab_requests lr ON ri.request_id = lr.request_id
          JOIN inventory_items ii ON ri.item_id = ii.item_id
          JOIN users u ON lr.requester_id = u.user_id
          WHERE lr.department = '$tech_department'
          $filter_sql
          ORDER BY ri.issue_date DESC, ri.expected_return_date ASC";

$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

// Get statistics
$total_issued = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                              JOIN lab_requests lr ON ri.request_id = lr.request_id 
                              WHERE lr.department = '$tech_department' 
                              AND ri.is_returned = 0 AND ri.quantity_issued IS NOT NULL")->fetch_assoc()['count'];

$total_returned = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                                JOIN lab_requests lr ON ri.request_id = lr.request_id 
                                WHERE lr.department = '$tech_department' 
                                AND ri.is_returned = 1")->fetch_assoc()['count'];

$total_overdue = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                               JOIN lab_requests lr ON ri.request_id = lr.request_id 
                               WHERE lr.department = '$tech_department' 
                               AND ri.is_returned = 0 
                               AND ri.expected_return_date < CURDATE() 
                               AND ri.quantity_issued IS NOT NULL")->fetch_assoc()['count'];

// Now include header
$page_title = 'Item Returns';
require_once 'includes/header.php';
?>

<!-- Display Messages -->
<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-undo text-primary"></i> Item Returns Management</h2>
        <p class="text-muted mb-0">Track issued items and process returns</p>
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
            <div class="stat-label">Currently Issued</div>
            <div class="stat-value"><?php echo $total_issued; ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
            <i class="fas fa-check-circle stat-icon"></i>
            <div class="stat-label">Total Returned</div>
            <div class="stat-value"><?php echo $total_returned; ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card" style="background: linear-gradient(135deg, #fa709a, #fee140);">
            <i class="fas fa-exclamation-triangle stat-icon"></i>
            <div class="stat-label">Overdue Returns</div>
            <div class="stat-value"><?php echo $total_overdue; ?></div>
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
                            <?php if (!$item['is_returned']): ?>
                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#returnModal<?php echo $item['request_item_id']; ?>">
                                    <i class="fas fa-undo"></i> Process Return
                                </button>
                            <?php else: ?>
                                <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $item['request_item_id']; ?>">
                                    <i class="fas fa-eye"></i> View Details
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    
                    <!-- Return Modal -->
                    <?php if (!$item['is_returned']): ?>
                    <div class="modal fade" id="returnModal<?php echo $item['request_item_id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Process Return</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="request_item_id" value="<?php echo $item['request_item_id']; ?>">
                                        <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                                        <input type="hidden" name="quantity_issued" value="<?php echo $item['quantity_issued']; ?>">
                                        
                                        <div class="mb-3">
                                            <strong>Item:</strong> <?php echo htmlspecialchars($item['item_name']); ?><br>
                                            <strong>Issued:</strong> <?php echo $item['quantity_issued']; ?> <?php echo htmlspecialchars($item['unit']); ?><br>
                                            <strong>Requester:</strong> <?php echo htmlspecialchars($item['requester_name']); ?>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Quantity Returned *</label>
                                            <input type="number" class="form-control" name="quantity_returned" 
                                                   max="<?php echo $item['quantity_issued']; ?>" 
                                                   value="<?php echo $item['quantity_issued']; ?>" required>
                                            <small class="text-muted">Max: <?php echo $item['quantity_issued']; ?></small>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Condition *</label>
                                            <select class="form-select" name="return_condition" required>
                                                <option value="Good">Good - No issues</option>
                                                <option value="Fair">Fair - Minor wear</option>
                                                <option value="Poor">Poor - Needs repair</option>
                                                <option value="Damaged">Damaged - Unusable</option>
                                                <option value="Lost">Lost - Not returned</option>
                                            </select>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Remarks</label>
                                            <textarea class="form-control" name="return_remarks" rows="3" 
                                                      placeholder="Any damage, missing parts, or notes..."></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" name="process_return" class="btn btn-primary">
                                            <i class="fas fa-check"></i> Process Return
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- View Details Modal -->
                    <?php if ($item['is_returned']): ?>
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
                                        <tr>
                                            <th>Qty Returned:</th>
                                            <td><?php echo $item['quantity_returned']; ?> <?php echo htmlspecialchars($item['unit']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Issue Date:</th>
                                            <td><?php echo date('M d, Y h:i A', strtotime($item['issue_date'])); ?></td>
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
                                        <?php if ($item['return_remarks']): ?>
                                        <tr>
                                            <th>Remarks:</th>
                                            <td><?php echo nl2br(htmlspecialchars($item['return_remarks'])); ?></td>
                                        </tr>
                                        <?php endif; ?>
                                    </table>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Define export functions first (before document.ready)
window.exportReturnsPDF = function() {
    console.log('PDF Export clicked');
    window.open('returns_export_pdf.php?filter=<?php echo $filter; ?>', '_blank');
};

window.exportReturnsExcel = function() {
    console.log('Excel Export clicked');
    let csv = [];
    csv.push('SLIMS - Science Laboratory Inventory Management System');
    csv.push('<?php echo INSTITUTION; ?> - <?php echo FACULTY; ?>');
    csv.push('');
    csv.push('Item Returns Report - <?php echo $tech_department; ?> Department');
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
    link.setAttribute('download', 'item_returns_<?php echo $tech_department; ?>_<?php echo date("Y-m-d"); ?>.csv');
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};

// Initialize DataTable after export functions are defined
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
