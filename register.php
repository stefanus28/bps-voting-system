<?php
ob_start();
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

function debug_log($message) {
    error_log(date('[Y-m-d H:i:s] ') . $message . "\n", 3, "debug.log");
}

debug_log("Script started");
debug_log("POST data: " . print_r($_POST, true));
debug_log("FILES data: " . print_r($_FILES, true));

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'signup') {
    debug_log("Form submitted");
    
    $username = $_POST['username'];
    $jabatan = $_POST['jabatan'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validasi panjang password dan keamanannya
    if (strlen($password) < 8 || 
        !preg_match('/[A-Z]/', $password) || 
        !preg_match('/[a-z]/', $password) || 
        !preg_match('/[0-9]/', $password)) {
        debug_log("Password validation failed");
        echo "<script>alert('Password harus minimal 8 karakter dan mengandung huruf besar, huruf kecil, serta angka!'); window.location.href='index.php';</script>";
        exit();
    }

    // Periksa apakah password dan confirm password cocok
    if ($password !== $confirm_password) {
        debug_log("Password confirmation mismatch");
        echo "<script>alert('Password dan Confirm Password tidak sesuai!'); window.location.href='index.php';</script>";
        exit();
    }

    // Handle image upload
    $pic_url = 'uploads/download.jpeg';
    if(isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] != UPLOAD_ERR_NO_FILE) {
        debug_log("Profile picture is set in FILES array");
        if ($_FILES['profile_picture']['error'] == UPLOAD_ERR_OK) {
            debug_log("File uploaded successfully");
            
            $allowed = array('jpg', 'jpeg', 'png', 'gif');
            $filename = $_FILES['profile_picture']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if(!in_array($ext, $allowed)) {
                debug_log("Invalid file format: " . $ext);
                echo "<script>alert('Format file tidak diizinkan. Gunakan jpg, jpeg, png, atau gif.'); window.location.href='index.php';</script>";
                exit();
            }
            
            $upload_dir = __DIR__ . '/uploads/';
            if (!file_exists($upload_dir)) {
                if (!mkdir($upload_dir, 0777, true)) {
                    debug_log("Failed to create upload directory: " . $upload_dir);
                    echo "<script>alert('Gagal membuat direktori upload.'); window.location.href='index.php';</script>";
                    exit();
                }
                debug_log("Created upload directory: " . $upload_dir);
            }
            
            $new_filename = 'profile_' . uniqid() . '.' . $ext;
            $destination = $upload_dir . $new_filename;
            
            debug_log("Attempting to move uploaded file to: " . $destination);
            if(move_uploaded_file($_FILES['profile_picture']['tmp_name'], $destination)) {
                $pic_url = 'uploads/' . $new_filename;
                debug_log("File successfully moved. pic_url: " . $pic_url);
            } else {
                $upload_error = error_get_last();
                debug_log("Failed to move uploaded file. Error: " . print_r($upload_error, true));
                echo "<script>alert('Gagal mengunggah gambar. Silakan coba lagi.'); window.location.href='index.php';</script>";
                exit();
            }
        } else {
            debug_log("File upload error: " . $_FILES['profile_picture']['error']);
            echo "<script>alert('Terjadi kesalahan saat mengunggah file.'); window.location.href='index.php';</script>";
            exit();
        }
    } else {
        debug_log("No file uploaded");
    }

    // Hash the password using Argon2id
    $password_hash = password_hash($password, PASSWORD_ARGON2ID, [
        'memory_cost' => 131072, // 128MB in KiB
        'time_cost'   => 6,      // 6 iterations
        'threads'     => 2       // 2 threads
    ]);

    // Koneksi ke database
    $open = mysqli_connect("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");
    
    if (!$open) {
        debug_log("Database connection failed: " . mysqli_connect_error());
        die("Koneksi ke Database Gagal: " . mysqli_connect_error());
    }
    debug_log("Database connected successfully");

    // Cek apakah username sudah ada
    $sql_check = "SELECT * FROM user WHERE username = ?";
    $stmt_check = mysqli_prepare($open, $sql_check);
    if ($stmt_check === false) {
        debug_log("Prepare failed for username check: " . mysqli_error($open));
        echo "<script>alert('Registrasi gagal! Silakan coba lagi.'); window.location.href='index.php';</script>";
        exit();
    }
    
    mysqli_stmt_bind_param($stmt_check, "s", $username);
    mysqli_stmt_execute($stmt_check);
    $result_check = mysqli_stmt_get_result($stmt_check);

    if (mysqli_num_rows($result_check) > 0) {
        debug_log("Username already exists");
        echo "<script>alert('Username sudah terdaftar! Silakan pilih username lain.'); window.location.href='index.php';</script>";
        exit();
    }

    // Insert new user
    $sql_insert = "INSERT INTO user (username, password, pic_url, jabatan) VALUES (?, ?, ?, ?)";
    $stmt_insert = mysqli_prepare($open, $sql_insert);
    
    if ($stmt_insert === false) {
        debug_log("Prepare failed for insert: " . mysqli_error($open));
        echo "<script>alert('Registrasi gagal! Silakan coba lagi.'); window.location.href='index.php';</script>";
        exit();
    }
    
    mysqli_stmt_bind_param($stmt_insert, "ssss", $username, $password_hash, $pic_url, $jabatan);
    
    debug_log("Executing insert query with pic_url: " . $pic_url);
    if (mysqli_stmt_execute($stmt_insert)) {
        debug_log("User inserted successfully");
        echo "<script>alert('Registrasi berhasil! Silakan login.'); window.location.href='index.php';</script>";
    } else {
        debug_log("Insert failed: " . mysqli_stmt_error($stmt_insert));
        echo "<script>alert('Registrasi gagal! Silakan coba lagi.'); window.location.href='index.php';</script>";
    }

    // Close connection
    mysqli_close($open);
} else {
    debug_log("Form not submitted or action is not signup");
}

debug_log("Script ended");
?>