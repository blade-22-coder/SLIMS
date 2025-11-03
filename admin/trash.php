<?php
$page_title = 'Trash / Recycle Bin';

// Start session and load config BEFORE any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Require admin role
requireLogin();
requireRole(array('admin'));

$conn = getDBConnection();

// Handle restore
if (isset($_GET['restore']) && isset($_GET['trash_id'])) {
    $trash_id = intval($_GET['trash_id']);
    
    // Get trash item
    $stmt = $conn->prepare("SELECT * FROM trash WHERE trash_id = ?");
    $stmt->bind_param("i", $trash_id);
    $stmt->execute();
    $trash_item = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($trash_item) {
        $item_type = $trash_item['item_type'];
        $item_id = $trash_item['item_id'];
        
        // Restore based on type
        if ($item_type == 'user') {
            $stmt = $conn->prepare("UPDATE users SET deleted_at = NULL WHERE user_id = ?");
            $stmt->bind_param("i", $item_id);
            if ($stmt->execute()) {
                // Remove from trash
                $conn->query("DELETE FROM trash WHERE trash_id = $trash_id");
                logActivity($conn, $_SESSION['user_id'], 'Restore User', "Restored user ID: $item_id from trash");
                $_SESSION['success'] = 'User restored successfully!';
            }
            $stmt->close();
        } elseif ($item_type == 'inventory') {
            $stmt = $conn->prepare("UPDATE inventory_items SET deleted_at = NULL WHERE item_id = ?");
            $stmt->bind_param("i", $item_id);
            if ($stmt->execute()) {
                $conn->query("DELETE FROM trash WHERE trash_id = $trash_id");
                logActivity($conn, $_SESSION['user_id'], 'Restore Inventory', "Restored inventory item ID: $item_id from trash");
                $_SESSION['success'] = 'Inventory item restored successfully!';
            }
            $stmt->close();
        } elseif ($item_type == 'request') {
            $stmt = $conn->prepare("UPDATE lab_requests SET deleted_at = NULL WHERE request_id = ?");
            $stmt->bind_param("i", $item_id);
            if ($stmt->execute()) {
                $conn->query("DELETE FROM trash WHERE trash_id = $trash_id");
                logActivity($conn, $_SESSION['user_id'], 'Restore Request', "Restored request ID: $item_id from trash");
                $_SESSION['success'] = 'Request restored successfully!';
            }
            $stmt->close();
        } elseif ($item_type == 'maintenance') {
            $stmt = $conn->prepare("UPDATE maintenance_records SET deleted_at = NULL WHERE maintenance_id = ?");
            $stmt->bind_param("i", $item_id);
            if ($stmt->execute()) {
                $conn->query("DELETE FROM trash WHERE trash_id = $trash_id");
                logActivity($conn, $_SESSION['user_id'], 'Restore Maintenance', "Restored maintenance record ID: $item_id from trash");
                $_SESSION['success'] = 'Maintenance record restored successfully!';
            }
            $stmt->close();
        }
    }
    
    header('Location: trash.php');
    exit();
}

// Handle permanent delete
if (isset($_GET['permanent_delete']) && isset($_GET['trash_id'])) {
    $trash_id = intval($_GET['trash_id']);
    
    // Get trash item
    $stmt = $conn->prepare("SELECT * FROM trash WHERE trash_id = ?");
    $stmt->bind_param("i", $trash_id);
    $stmt->execute();
    $trash_item = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($trash_item) {
        $item_type = $trash_item['item_type'];
        $item_id = $trash_item['item_id'];
        
        // Permanently delete based on type
        if ($item_type == 'user') {
            $conn->query("DELETE FROM users WHERE user_id = $item_id");
            logActivity($conn, $_SESSION['user_id'], 'Permanent Delete User', "Permanently deleted user ID: $item_id");
        } elseif ($item_type == 'inventory') {
            $conn->query("DELETE FROM inventory_items WHERE item_id = $item_id");
            logActivity($conn, $_SESSION['user_id'], 'Permanent Delete Inventory', "Permanently deleted inventory item ID: $item_id");
        } elseif ($item_type == 'request') {
            $conn->query("DELETE FROM lab_requests WHERE request_id = $item_id");
            logActivity($conn, $_SESSION['user_id'], 'Permanent Delete Request', "Permanently deleted request ID: $item_id");
        } elseif ($item_type == 'maintenance') {
            $conn->query("DELETE FROM maintenance_records WHERE maintenance_id = $item_id");
            logActivity($conn, $_SESSION['user_id'], 'Permanent Delete Maintenance', "Permanently deleted maintenance record ID: $item_id");
        }
        
        // Remove from trash
        $conn->query("DELETE FROM trash WHERE trash_id = $trash_id");
        $_SESSION['success'] = 'Item permanently deleted!';
    }
    
    header('Location: trash.php');
    exit();
}

// Handle empty trash
if (isset($_GET['empty_trash'])) {
    // Get all trash items
    $result = $conn->query("SELECT * FROM trash");
    while ($trash_item = $result->fetch_assoc()) {
        $item_type = $trash_item['item_type'];
        $item_id = $trash_item['item_id'];
        
        // Permanently delete all
        if ($item_type == 'user') {
            $conn->query("DELETE FROM users WHERE user_id = $item_id");
        } elseif ($item_type == 'inventory') {
            $conn->query("DELETE FROM inventory_items WHERE item_id = $item_id");
        } elseif ($item_type == 'request') {
            $conn->query("DELETE FROM lab_requests WHERE request_id = $item_id");
        } elseif ($item_type == 'maintenance') {
            $conn->query("DELETE FROM maintenance_records WHERE maintenance_id = $item_id");
        }
    }
    
    // Empty trash table
    $conn->query("DELETE FROM trash");
    logActivity($conn, $_SESSION['user_id'], 'Empty Trash', "Emptied all items from trash");
    $_SESSION['success'] = 'Trash emptied successfully!';
    
    header('Location: trash.php');
    exit();
}

// Fetch all trash items
$trash_items = array();
$query = "SELECT t.*, u.full_name as deleted_by_name 
          FROM trash t 
          JOIN users u ON t.deleted_by = u.user_id 
          ORDER BY t.deleted_at DESC";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    $trash_items[] = $row;
}

require_once 'includes/header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-trash-restore text-primary"></i> Trash / Recycle Bin</h2>
        <p class="text-muted mb-0">Restore or permanently delete items</p>
    </div>
    <?php if (!empty($trash_items)): ?>
    <button class="btn btn-danger" onclick="if(confirm('Permanently delete ALL items in trash? This cannot be undone!')) window.location.href='trash.php?empty_trash=1'">
        <i class="fas fa-trash-alt"></i> Empty Trash
    </button>
    <?php endif; ?>
</div>

<!-- Alert Messages -->
<?php if (isset($_SESSION['success'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Trash Items -->
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if (empty($trash_items)): ?>
        <div class="text-center py-5">
            <i class="fas fa-trash fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">Trash is empty</h5>
            <p class="text-muted">Deleted items will appear here</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Type</th>
                        <th>Item Details</th>
                        <th>Deleted By</th>
                        <th>Deleted At</th>
                        <th>Reason</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($trash_items as $item): ?>
                    <?php
                    $data = json_decode($item['item_data'], true);
                    $item_name = '';
                    if ($item['item_type'] == 'user') {
                        $item_name = $data['full_name'] . ' (' . $data['username'] . ')';
                    } elseif ($item['item_type'] == 'inventory') {
                        $item_name = $data['item_name'] . ' (' . $data['item_code'] . ')';
                    } elseif ($item['item_type'] == 'request') {
                        $item_name = 'Request #' . $data['request_code'];
                    } elseif ($item['item_type'] == 'maintenance') {
                        $item_name = 'Maintenance #' . $data['maintenance_id'];
                    }
                    ?>
                    <tr>
                        <td>
                            <span class="badge bg-info">
                                <?php echo ucfirst($item['item_type']); ?>
                            </span>
                        </td>
                        <td><strong><?php echo htmlspecialchars($item_name); ?></strong></td>
                        <td><?php echo htmlspecialchars($item['deleted_by_name']); ?></td>
                        <td><?php echo formatDateTime($item['deleted_at']); ?></td>
                        <td><?php echo htmlspecialchars(isset($item['reason']) ? $item['reason'] : 'N/A'); ?></td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="?restore=1&trash_id=<?php echo $item['trash_id']; ?>" 
                                   class="btn btn-outline-success" 
                                   title="Restore"
                                   onclick="return confirm('Restore this item?')">
                                    <i class="fas fa-undo"></i> Restore
                                </a>
                                <a href="?permanent_delete=1&trash_id=<?php echo $item['trash_id']; ?>" 
                                   class="btn btn-outline-danger" 
                                   title="Delete Permanently"
                                   onclick="return confirm('Permanently delete this item? This cannot be undone!')">
                                    <i class="fas fa-times"></i> Delete Forever
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>


<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>
