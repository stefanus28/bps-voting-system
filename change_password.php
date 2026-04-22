<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['login']) || $_SESSION['login'] != 1) {
    echo json_encode(['success' => false, 'message' => 'User is not logged in.']);
    exit();
}

// Get user ID from session
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

// Database connection
$conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit();
}

// Get the new password from the POST request
$new_password = isset($_POST['newPassword']) ? $_POST['newPassword'] : '';

// Validate password
if (empty($new_password)) {
    echo json_encode(['success' => false, 'message' => 'Password cannot be empty.']);
    exit();
}

// Validate password strength
if (strlen($new_password) < 8 || 
    !preg_match('/[A-Z]/', $new_password) || 
    !preg_match('/[a-z]/', $new_password) || 
    !preg_match('/[0-9]/', $new_password)) {
    echo json_encode(['success' => false, 'message' => 'Password harus minimal 8 karakter dan mengandung huruf besar, huruf kecil, serta angka!']);
    exit();
}

// Hash the new password using Argon2id
$password_hash = password_hash($new_password, PASSWORD_ARGON2ID, [
    'memory_cost' => 131072, // 128MB in KiB
    'time_cost'   => 6,      // 6 iterations
    'threads'     => 2       // 2 threads
]);

// Update the password in the user table
$update_sql = "UPDATE user SET password = ? WHERE ID = ?";
$stmt = $conn->prepare($update_sql);

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare statement failed: ' . $conn->error]);
    exit();
}

$stmt->bind_param('si', $password_hash, $user_id);

if ($stmt->execute()) {
    // Log the operation in the account_log table
    $admin_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : NULL;
    
    $log_sql = "INSERT INTO account_log (user_id, operation_status, admin_id) VALUES (?, 'PASSWORD_CHANGE', ?)";
    $log_stmt = $conn->prepare($log_sql);
    
    if (!$log_stmt) {
        echo json_encode(['success' => false, 'message' => 'Failed to prepare log statement: ' . $conn->error]);
        exit();
    }

    // Bind parameters for the log entry
    $log_stmt->bind_param('ii', $user_id, $admin_id);

    if ($log_stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Password berhasil diubah.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to log password change: ' . $log_stmt->error]);
    }

    $log_stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update password: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>