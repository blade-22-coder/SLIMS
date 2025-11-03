<?php
$page_title = 'Maintenance Details';
require_once 'includes/header.php';

$conn = getDBConnection();
$maintenance_id = intval(isset($_GET['id']) ? $_GET['id'] : 0);

// Fetch maintenance details
$stmt = $conn->prepare("SELECT mr.*, ii.item_name, ii.item_code, u.full_name as recorded_by_name
                       FROM maintenance_records mr
                       JOIN inventory_items ii ON mr.item_id = ii.item_id
                       JOIN users u ON mr.recorded_by = u.user_id
                       WHERE mr.maintenance_id = ?");
$stmt->bind_param("i", $maintenance_id);
$stmt->execute();
$maintenance = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$maintenance) {
    $_SESSION['error'] = 'Maintenance record not found.';
    header('Location: maintenance.php');
    exit();
}
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-tools text-primary"></i> Maintenance Details</h2>
        <p class="text-muted mb-0">View maintenance record information</p>
    </div>
    <a href="maintenance.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to Maintenance
    </a>
</div>

<div class="row">
    <div class="col-lg-8">
        <!-- Maintenance Information -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Maintenance Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Item Code:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars($maintenance['item_code']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Item Name:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars($maintenance['item_name']); ?></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Maintenance Type:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars($maintenance['maintenance_type']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Status:</strong>
                        <p>
                            <?php
                            $badge_class = 'bg-secondary';
                            if ($maintenance['status'] == 'Completed') $badge_class = 'bg-success';
                            elseif ($maintenance['status'] == 'Scheduled') $badge_class = 'bg-info';
                            elseif ($maintenance['status'] == 'In Progress') $badge_class = 'bg-warning';
                            ?>
                            <span class="badge <?php echo $badge_class; ?>">
                                <?php echo htmlspecialchars($maintenance['status']); ?>
                            </span>
                        </p>
                    </div>
                </div>
                
                <div class="mb-3">
                    <strong>Description:</strong>
                    <p class="text-muted"><?php echo htmlspecialchars($maintenance['description']); ?></p>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Maintenance Date:</strong>
                        <p class="text-muted"><?php echo formatDate($maintenance['maintenance_date']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Next Maintenance:</strong>
                        <p class="text-muted"><?php echo $maintenance['next_maintenance_date'] ? formatDate($maintenance['next_maintenance_date']) : 'Not scheduled'; ?></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Performed By:</strong>
                        <p class="text-muted"><?php echo htmlspecialchars($maintenance['performed_by']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <strong>Cost:</strong>
                        <p class="text-muted">UGX <?php echo number_format($maintenance['cost']); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <!-- Record Information -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-user"></i> Record Information</h5>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <strong>Recorded By:</strong>
                    <p class="text-muted"><?php echo htmlspecialchars($maintenance['recorded_by_name']); ?></p>
                </div>
                <div class="mb-2">
                    <strong>Created:</strong>
                    <p class="text-muted"><?php echo formatDateTime($maintenance['created_at']); ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>
