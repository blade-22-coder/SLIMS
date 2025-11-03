<?php
// Database Configuration for SLIMS
// Busitema University - Faculty of Science and Education

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'slims_db');

// Create database connection
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    return $conn;
}

// Close database connection
function closeDBConnection($conn) {
    if ($conn instanceof mysqli) {
        // Check if connection is still open using ping
        try {
            if (@$conn->ping()) {
                $conn->close();
            }
        } catch (Exception $e) {
            // Connection already closed or error, safely ignore
        }
    }
}
?>
