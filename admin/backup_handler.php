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

// Create backup
if (isset($_GET['action']) && $_GET['action'] == 'create') {
    $backup_dir = __DIR__ . '/../backups/';
    
    // Create backups directory if it doesn't exist
    if (!file_exists($backup_dir)) {
        mkdir($backup_dir, 0777, true);
    }
    
    $backup_filename = 'slims_backup_' . date('Y-m-d_H-i-s') . '.sql';
    $backup_path = $backup_dir . $backup_filename;
    
    // Database credentials from config
    $db_host = DB_HOST;
    $db_user = DB_USER;
    $db_pass = DB_PASS;
    $db_name = DB_NAME;
    
    // Build mysqldump command
    $command = "mysqldump --host=$db_host --user=$db_user --password=$db_pass $db_name > \"$backup_path\" 2>&1";
    
    // Execute backup
    exec($command, $output, $return_var);
    
    if ($return_var === 0 && file_exists($backup_path) && filesize($backup_path) > 0) {
        logActivity($conn, $_SESSION['user_id'], 'Create Backup', "Database backup created: $backup_filename");
        $_SESSION['success'] = "Backup created successfully: $backup_filename";
    } else {
        // Fallback: PHP-based backup
        $backup_content = generatePHPBackup($conn);
        if (file_put_contents($backup_path, $backup_content)) {
            logActivity($conn, $_SESSION['user_id'], 'Create Backup', "Database backup created (PHP method): $backup_filename");
            $_SESSION['success'] = "Backup created successfully: $backup_filename";
        } else {
            $_SESSION['error'] = 'Failed to create backup. Error: ' . implode("\n", $output);
        }
    }
    
    header('Location: backup.php');
    exit();
}

// Delete backup
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['file'])) {
    $filename = basename($_GET['file']); // Security: prevent directory traversal
    $backup_path = __DIR__ . '/../backups/' . $filename;
    
    if (file_exists($backup_path) && unlink($backup_path)) {
        logActivity($conn, $_SESSION['user_id'], 'Delete Backup', "Deleted backup: $filename");
        $_SESSION['success'] = 'Backup deleted successfully!';
    } else {
        $_SESSION['error'] = 'Failed to delete backup file.';
    }
    
    header('Location: backup.php');
    exit();
}

// Download backup
if (isset($_GET['action']) && $_GET['action'] == 'download' && isset($_GET['file'])) {
    $filename = basename($_GET['file']);
    $backup_path = __DIR__ . '/../backups/' . $filename;
    
    if (file_exists($backup_path)) {
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($backup_path));
        readfile($backup_path);
        exit();
    } else {
        $_SESSION['error'] = 'Backup file not found.';
        header('Location: backup.php');
        exit();
    }
}

// PHP-based backup function (fallback if mysqldump not available)
function generatePHPBackup($conn) {
    $backup = "-- SLIMS Database Backup\n";
    $backup .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
    $backup .= "SET FOREIGN_KEY_CHECKS=0;\n\n";
    
    // Get all tables
    $tables = array();
    $result = $conn->query("SHOW TABLES");
    while ($row = $result->fetch_array()) {
        $tables[] = $row[0];
    }
    
    foreach ($tables as $table) {
        // Get table structure
        $result = $conn->query("SHOW CREATE TABLE `$table`");
        $row = $result->fetch_array();
        $backup .= "\n-- Table: $table\n";
        $backup .= "DROP TABLE IF EXISTS `$table`;\n";
        $backup .= $row[1] . ";\n\n";
        
        // Get table data
        $result = $conn->query("SELECT * FROM `$table`");
        if ($result->num_rows > 0) {
            $backup .= "-- Data for table: $table\n";
            while ($row = $result->fetch_assoc()) {
                $values = array();
                foreach ($row as $value) {
                    if ($value === null) {
                        $values[] = 'NULL';
                    } else {
                        $values[] = "'" . $conn->real_escape_string($value) . "'";
                    }
                }
                $backup .= "INSERT INTO `$table` VALUES (" . implode(', ', $values) . ");\n";
            }
            $backup .= "\n";
        }
    }
    
    $backup .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $backup;
}

closeDBConnection($conn);
?>
