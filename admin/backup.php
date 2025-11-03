<?php
$page_title = 'Backup & Restore';
require_once 'includes/header.php';

$conn = getDBConnection();

// Get list of backup files
$backup_dir = __DIR__ . '/../backups/';
$backup_files = array();

if (file_exists($backup_dir)) {
    $files = scandir($backup_dir);
    foreach ($files as $file) {
        if ($file != '.' && $file != '..' && pathinfo($file, PATHINFO_EXTENSION) == 'sql') {
            $filepath = $backup_dir . $file;
            $backup_files[] = array(
                'name' => $file,
                'size' => filesize($filepath),
                'date' => date('Y-m-d H:i:s', filemtime($filepath))
            );
        }
    }
    // Sort by date descending
    usort($backup_files, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });
}
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1"><i class="fas fa-database text-primary"></i> Backup & Restore</h2>
        <p class="text-muted mb-0">Manage database backups and restoration</p>
    </div>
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

<!-- Backup Section -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-download"></i> Create Backup</h5>
            </div>
            <div class="card-body">
                <p>Create a complete backup of the SLIMS database. This will include all tables and data.</p>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> <strong>Note:</strong> Backup files will be saved in the <code>backups/</code> directory.
                </div>
                
                <a href="backup_handler.php?action=create" class="btn btn-primary btn-lg w-100"
                   onclick="return confirm('Create a backup of the database now?')">
                    <i class="fas fa-download"></i> Create Database Backup
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="fas fa-upload"></i> Restore Backup</h5>
            </div>
            <div class="card-body">
                <p>Restore the database from a previous backup file.</p>
                
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> <strong>Warning:</strong> This will replace all current data!
                </div>
                
                <form method="POST" action="restore_handler.php" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="backup_file" class="form-label">Select Backup File</label>
                        <input type="file" class="form-control" name="backup_file" accept=".sql" required>
                    </div>
                    <button type="submit" name="restore_backup" class="btn btn-warning btn-lg w-100"
                            onclick="return confirm('Are you sure? This will replace all current data!')">
                        <i class="fas fa-upload"></i> Restore Database
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Backup History -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-history"></i> Backup History</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Backup File</th>
                        <th>Date Created</th>
                        <th>File Size</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($backup_files)): ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">
                            <i class="fas fa-folder-open fa-3x mb-3"></i>
                            <p>No backup files found. Create your first backup above.</p>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($backup_files as $backup): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($backup['name']); ?></strong></td>
                        <td><?php echo formatDateTime($backup['date']); ?></td>
                        <td><?php echo number_format($backup['size'] / 1024, 2); ?> KB</td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="backup_handler.php?action=download&file=<?php echo urlencode($backup['name']); ?>" 
                                   class="btn btn-outline-primary" title="Download">
                                    <i class="fas fa-download"></i>
                                </a>
                                <a href="backup_handler.php?action=delete&file=<?php echo urlencode($backup['name']); ?>" 
                                   class="btn btn-outline-danger" title="Delete"
                                   onclick="return confirm('Delete this backup file?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Automated Backup Settings -->
<div class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0"><i class="fas fa-cog"></i> Automated Backup Settings</h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="auto_backup" class="form-label">Enable Automated Backups</label>
                    <select class="form-select" name="auto_backup">
                        <option value="disabled">Disabled</option>
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="backup_time" class="form-label">Backup Time</label>
                    <input type="time" class="form-control" name="backup_time" value="02:00">
                </div>
            </div>
            <div class="mb-3">
                <label for="retention_days" class="form-label">Retention Period (days)</label>
                <input type="number" class="form-control" name="retention_days" value="30" min="1" max="365">
                <small class="text-muted">Backups older than this will be automatically deleted</small>
            </div>
            <button type="submit" name="save_settings" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Settings
            </button>
        </form>
    </div>
</div>


<?php
closeDBConnection($conn);
require_once 'includes/footer.php';
?>
