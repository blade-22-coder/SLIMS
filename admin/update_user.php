<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Require admin role
requireLogin();
requireRole(array('admin'));

header('Content-Type: application/json');

$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
    $user_id = intval($_POST['user_id']);
    $full_name = sanitizeInput($_POST['full_name']);
    $username = sanitizeInput($_POST['username']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $role = sanitizeInput($_POST['role']);
    $department = sanitizeInput($_POST['department']);
    $status = sanitizeInput($_POST['status']);
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    
    // Check if username or email already exists for other users
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE (username = ? OR email = ?) AND user_id != ?");
    $stmt->bind_param("ssi", $username, $email, $user_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Username or email already exists']);
        exit();
    }
    $stmt->close();
    
    // Update user
    if (!empty($password)) {
        // Update with new password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, username = ?, email = ?, phone = ?, 
                               role = ?, department = ?, status = ?, password = ? WHERE user_id = ?");
        $stmt->bind_param("ssssssssi", $full_name, $username, $email, $phone, $role, $department, $status, $password_hash, $user_id);
    } else {
        // Update without changing password
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, username = ?, email = ?, phone = ?, 
                               role = ?, department = ?, status = ? WHERE user_id = ?");
        $stmt->bind_param("sssssssi", $full_name, $username, $email, $phone, $role, $department, $status, $user_id);
    }
    
    if ($stmt->execute()) {
        logActivity($conn, $_SESSION['user_id'], 'Update User', "Updated user: $full_name (ID: $user_id)");
        echo json_encode(['success' => true, 'message' => 'User updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update user']);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}

closeDBConnection($conn);
?>
