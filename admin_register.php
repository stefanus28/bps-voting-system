<?php
ob_start();
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

function debug_log($message) {
    error_log(date('[Y-m-d H:i:s] ') . $message . "\n", 3, "debug_admin.log");
}

debug_log("Admin registration script started");
debug_log("POST data: " . print_r($_POST, true));

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'admin_signup') {
    debug_log("Admin registration form submitted");
    
    $username = $_POST['username'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validate password length and complexity
    if (strlen($password) < 12 || 
        !preg_match('/[A-Z]/', $password) || 
        !preg_match('/[a-z]/', $password) || 
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[^A-Za-z0-9]/', $password)) {
        debug_log("Password validation failed");
        echo "<script>alert('Password must be at least 12 characters and contain uppercase, lowercase, numbers, and special characters!'); window.location.href='admin-register.php';</script>";
        exit();
    }

    // Check if password and confirm password match
    if ($password !== $confirm_password) {
        debug_log("Password confirmation mismatch");
        echo "<script>alert('Password and Confirm Password do not match!'); window.location.href='admin-register.php';</script>";
        exit();
    }

    // Hash the password using Argon2id with increased security parameters
    $password_hash = password_hash($password, PASSWORD_ARGON2ID, [
        'memory_cost' => 131072,   // 128MB in KiB
        'time_cost'   => 6,        // 6 iterations
        'threads'     => 1         // 1 thread
    ]);

    // Connect to database
    $open = mysqli_connect("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");
    
    if (!$open) {
        debug_log("Database connection failed: " . mysqli_connect_error());
        die("Database Connection Failed: " . mysqli_connect_error());
    }
    debug_log("Database connected successfully");

    // Check if admin username already exists
    $sql_check = "SELECT * FROM admin WHERE username = ?";
    $stmt_check = mysqli_prepare($open, $sql_check);
    if ($stmt_check === false) {
        debug_log("Prepare failed for username check: " . mysqli_error($open));
        echo "<script>alert('Registration failed! Please try again.'); window.location.href='admin-register.php';</script>";
        exit();
    }
    
    mysqli_stmt_bind_param($stmt_check, "s", $username);
    mysqli_stmt_execute($stmt_check);
    $result_check = mysqli_stmt_get_result($stmt_check);

    if (mysqli_num_rows($result_check) > 0) {
        debug_log("Admin username already exists");
        echo "<script>alert('Username already registered! Please choose another username.'); window.location.href='admin-register.php';</script>";
        exit();
    }

    // Insert new admin
    $sql_insert = "INSERT INTO admin (username, password) VALUES (?, ?)";
    $stmt_insert = mysqli_prepare($open, $sql_insert);
    
    if ($stmt_insert === false) {
        debug_log("Prepare failed for insert: " . mysqli_error($open));
        echo "<script>alert('Registration failed! Please try again.'); window.location.href='admin-register.php';</script>";
        exit();
    }
    
    mysqli_stmt_bind_param($stmt_insert, "ss", $username, $password_hash);
    
    debug_log("Executing admin insert query");
    if (mysqli_stmt_execute($stmt_insert)) {
        debug_log("Admin inserted successfully");
        echo "<script>alert('Admin registration successful! Please login.'); window.location.href='index.php';</script>";
    } else {
        debug_log("Insert failed: " . mysqli_stmt_error($stmt_insert));
        echo "<script>alert('Registration failed! Please try again.'); window.location.href='admin-register.php';</script>";
    }

    // Close connection
    mysqli_close($open);
} else {
    debug_log("Form not submitted or action is not admin_signup");
}

debug_log("Script ended");
?>