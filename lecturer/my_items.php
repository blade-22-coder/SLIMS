<?php
$page_title = 'My Released Items';
require_once 'includes/header.php';

$conn = getDBConnection();
$lecturer_id = $_SESSION['user_id'];

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'active';

// Build filter SQL
$filter_sql = '';
if ($filter == 'active') {
    $filter_sql = "AND ri.is_returned = 0 AND ri.quantity_issued IS NOT NULL";
} elseif ($filter == 'returned') {
    $filter_sql = "AND ri.is_returned = 1";
} elseif ($filter == 'overdue') {
    $filter_sql = "AND ri.is_returned = 0 AND ri.expected_return_date < CURDATE() AND ri.quantity_issued IS NOT NULL";
}

// Fetch released items for this lecturer
$items = array();
$query = "SELECT ri.*, lr.request_code, lr.required_date, lr.purpose,
          ii.item_name, ii.serial_number, ii.unit, ii.location, ii.category
          FROM request_items ri
          JOIN lab_requests lr ON ri.request_id = lr.request_id
          JOIN inventory_items ii ON ri.item_id = ii.item_id
          WHERE lr.requester_id = ?
          $filter_sql
          ORDER BY ri.issue_date DESC, ri.expected_return_date ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $lecturer_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}
$stmt->close();

// Get statistics
$active_result = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                              JOIN lab_requests lr ON ri.request_id = lr.request_id 
                              WHERE lr.requester_id = $lecturer_id 
                              AND ri.is_returned = 0 AND ri.quantity_issued IS NOT NULL");
$active_items = $active_result ? $active_result->fetch_assoc()['count'] : 0;

$returned_result = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                                JOIN lab_requests lr ON ri.request_id = lr.request_id 
                                WHERE lr.requester_id = $lecturer_id 
                                AND ri.is_returned = 1");
$returned_items = $returned_result ? $returned_result->fetch_assoc()['count'] : 0;

$overdue_result = $conn->query("SELECT COUNT(*) as count FROM request_items ri 
                               JOIN lab_requests lr ON ri.request_id = lr.request_id 
                               WHERE lr.requester_id = $lecturer_id 
                               AND ri.is_returned = 0 
                               AND ri.expected_return_date < CURDATE() 
                               AND ri.quantity_issued IS NOT NULL");
$overdue_items = $overdue_result ? $overdue_result->fetch_assoc()['count'] : 0;
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-box-open text-primary"></i> My Released Items</h2>
        <p class="text-muted mb-0">Track items issued to you and their return status</p>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card stat-card" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
            <i class="fas fa-box-open stat-icon"></i>
            <div class="stat-value"><?php echo $active_items; ?></div>
            <div class="stat-label">Currently With Me</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
            <i class="fas fa-check-circle stat-icon"></i>
            <div class="stat-value"><?php echo $returned_items; ?></div>
            <div class="stat-label">Returned Items</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card" style="background: linear-gradient(135deg, #fa709a, #fee140);">
            <i class="fas fa-exclamation-triangle stat-icon"></i>
            <div class="stat-value"><?php echo $overdue_items; ?></div>
            <div class="stat-label">Overdue Returns</div>
        </div>
    </div>
</div>

<!-- Filter Buttons -->
<div class="mb-3">
    <div class="btn-group" role="group">
        <a href="my_items.php?filter=active" class="btn btn-sm <?php echo $filter == 'active' ? 'btn-primary' : 'btn-outline-primary'; ?>">
            <i class="fas fa-box-open"></i> Currently With Me
        </a>
        <a href="my_items.php?filter=overdue" class="btn btn-sm <?php echo $filter == 'overdue' ? 'btn-warning' : 'btn-outline-warning'; ?>">
            <i class="fas fa-exclamation-triangle"></i> Overdue
        </a>
        <a href="my_items.php?filter=returned" class="btn btn-sm <?php echo $filter == 'returned' ? 'btn-success' : 'btn-outline-success'; ?>">
            <i class="fas fa-check-circle"></i> Returned
        </a>
        <a href="my_items.php?filter=all" class="btn btn-sm <?php echo $filter == 'all' ? 'btn-secondary' : 'btn-outline-secondary'; ?>">
            <i class="fas fa-list"></i> All Items
        </a>
    </div>
</div>

<!-- Items Table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-list"></i> 
            <?php 
            if ($filter == 'active') echo 'Items Currently With Me';
            elseif ($filter == 'overdue') echo 'Overdue Returns';
            elseif ($filter == 'returned') echo 'Returned Items';
            else echo 'All My Items';
            ?>
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($items)): ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                <p class="text-muted">No items found</p>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover" id="itemsTable">
                <thead>
                    <tr>
                        <th>Request Code</th>
                        <th>Item</th>
                        <th>Serial Number</th>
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
                        $days_remaining = !$item['is_returned'] ? floor((strtotime($item['expected_return_date']) - time()) / 86400) : 0;
                    ?>
                    <tr class="<?php echo $is_overdue ? 'table-warning' : ''; ?>">
                        <td><strong><?php echo htmlspecialchars($item['request_code']); ?></strong></td>
                        <td>
                            <?php echo htmlspecialchars($item['item_name']); ?><br>
                            <small class="text-muted"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($item['category']); ?></small>
                        </td>
                        <td>
                            <?php if (!empty($item['serial_number_issued'])): ?>
                                <code><?php echo htmlspecialchars($item['serial_number_issued']); ?></code>
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $item['quantity_issued']; ?> <?php echo htmlspecialchars($item['unit']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($item['issue_date'])); ?></td>
                        <td>
                            <?php echo date('M d, Y', strtotime($item['expected_return_date'])); ?>
                            <?php if ($is_overdue): ?>
                                <br><span class="badge bg-danger"><?php echo $days_overdue; ?> days overdue!</span>
                            <?php elseif (!$item['is_returned'] && $days_remaining <= 3 && $days_remaining >= 0): ?>
                                <br><span class="badge bg-warning text-dark"><?php echo $days_remaining; ?> days left</span>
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
                                <span class="badge bg-<?php echo $is_overdue ? 'danger' : 'primary'; ?>">
                                    <?php echo $is_overdue ? 'Overdue' : 'With Me'; ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $item['request_item_id']; ?>">
                                <i class="fas fa-eye"></i> Details
                            </button>
                        </td>
                    </tr>
                    
                    <!-- View Details Modal -->
                    <div class="modal fade" id="viewModal<?php echo $item['request_item_id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header bg-primary text-white">
                                    <h5 class="modal-title"><i class="fas fa-info-circle"></i> Item Details</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6 class="text-primary mb-3"><i class="fas fa-box"></i> Item Information</h6>
                                            <table class="table table-sm table-borderless">
                                                <tr>
                                                    <th width="40%">Item Name:</th>
                                                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                                </tr>
                                                <tr>
                                                    <th>Serial Number:</th>
                                                    <td>
                                                        <?php if (!empty($item['serial_number_issued'])): ?>
                                                            <code><?php echo htmlspecialchars($item['serial_number_issued']); ?></code>
                                                        <?php else: ?>
                                                            <span class="text-muted">Not specified</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <th>Category:</th>
                                                    <td><span class="badge bg-info"><?php echo htmlspecialchars($item['category']); ?></span></td>
                                                </tr>
                                                <tr>
                                                    <th>Location:</th>
                                                    <td><?php echo htmlspecialchars($item['location']); ?></td>
                                                </tr>
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <h6 class="text-primary mb-3"><i class="fas fa-calendar"></i> Issue & Return Info</h6>
                                            <table class="table table-sm table-borderless">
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
                                                <?php if ($item['is_returned']): ?>
                                                <tr>
                                                    <th>Actual Return:</th>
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
                                                <?php endif; ?>
                                            </table>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($item['purpose'])): ?>
                                    <div class="mt-3">
                                        <h6 class="text-primary"><i class="fas fa-comment"></i> Purpose</h6>
                                        <p class="text-muted"><?php echo nl2br(htmlspecialchars($item['purpose'])); ?></p>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($item['is_returned'] && !empty($item['return_remarks'])): ?>
                                    <div class="mt-3">
                                        <div class="alert alert-info mb-0">
                                            <strong><i class="fas fa-comment"></i> Return Remarks:</strong>
                                            <p class="mb-0 mt-2"><?php echo nl2br(htmlspecialchars($item['return_remarks'])); ?></p>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!$item['is_returned'] && $is_overdue): ?>
                                    <div class="mt-3">
                                        <div class="alert alert-danger mb-0">
                                            <strong><i class="fas fa-exclamation-triangle"></i> Overdue Notice:</strong>
                                            <p class="mb-0 mt-2">This item is <?php echo $days_overdue; ?> days overdue. Please return it to the lab as soon as possible.</p>
                                        </div>
                                    </div>
                                    <?php endif; ?>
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
$(document).ready(function() {
    $('#itemsTable').DataTable({
        order: [[4, 'desc']],
        pageLength: 25
    });
});
</script>

<?php 
closeDBConnection($conn);
require_once 'includes/footer.php'; 
?>
