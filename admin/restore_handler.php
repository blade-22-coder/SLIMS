<?php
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
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['restore_backup'])) {
    if (isset($_FILES['backup_file']) && $_FILES['backup_file']['error'] == 0) {
        $file_extension = pathinfo($_FILES['backup_file']['name'], PATHINFO_EXTENSION);
        
        if ($file_extension != 'sql') {
            $_SESSION['error'] = 'Invalid file type. Only .sql files are allowed.';
        } else {
            $temp_file = $_FILES['backup_file']['tmp_name'];
            $sql_content = file_get_contents($temp_file);
            
            if ($sql_content) {
                // Disable foreign key checks
                $conn->query("SET FOREIGN_KEY_CHECKS=0");
                
                // Split SQL into individual queries
                $queries = array_filter(array_map('trim', explode(';', $sql_content)));
                
                $success_count = 0;
                $error_count = 0;
                $errors = array();
                
                foreach ($queries as $query) {
                    if (!empty($query)) {
                        if ($conn->query($query)) {
                            $success_count++;
                        } else {
                            $error_count++;
                            $errors[] = $conn->error;
                        }
                    }
                }
                
                // Re-enable foreign key checks
                $conn->query("SET FOREIGN_KEY_CHECKS=1");
                
                if ($error_count == 0) {
                    logActivity($conn, $_SESSION['user_id'], 'Restore Backup', "Database restored from: {$_FILES['backup_file']['name']}");
                    $_SESSION['success'] = "Database restored successfully! ($success_count queries executed)";
                } else {
                    logActivity($conn, $_SESSION['user_id'], 'Restore Backup Failed', "Attempted restore with $error_count errors");
                    $_SESSION['error'] = "Restore completed with errors. Success: $success_count, Errors: $error_count";
                }
            } else {
                $_SESSION['error'] = 'Failed to read backup file.';
            }
        }
    } else {
        $_SESSION['error'] = 'Please select a backup file to restore.';
    }
    
    header('Location: backup.php');
    exit();
}

closeDBConnection($conn);
?>
