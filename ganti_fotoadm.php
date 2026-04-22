<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: index.php");
    exit();
}

// Get admin info from session
$admin_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : 0;

// Check if user ID is provided
if (!isset($_GET['user_id'])) {
    echo "User ID not provided.";
    exit();
}

$user_id = intval($_GET['user_id']);

// Fetch current user picture
$conn = mysqli_connect("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");
if ($conn) {
    $result = mysqli_query($conn, "SELECT pic_url FROM user WHERE ID = $user_id");
    if ($result) {
        $user = mysqli_fetch_assoc($result);
        $current_pic = $user['pic_url'] ?: 'https://via.placeholder.com/150';
    } else {
        echo "User not found.";
        exit();
    }
} else {
    echo "Database connection failed.";
    exit();
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_photo'])) {
    $upload_success = false;
    $message = '';

    // Handle image upload
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] != UPLOAD_ERR_NO_FILE) {
        if ($_FILES['profile_picture']['error'] == UPLOAD_ERR_OK) {
            // Validate file type
            $allowed = array('jpg', 'jpeg', 'png', 'gif');
            $filename = $_FILES['profile_picture']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed)) {
                $message = "Format file tidak diizinkan. Gunakan jpg, jpeg, png, atau gif.";
            } else {
                // Create upload directory if it doesn't exist
                $upload_dir = __DIR__ . '/uploads/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                // Generate unique filename
                $new_filename = 'profile_' . uniqid() . '.' . $ext;
                $destination = $upload_dir . $new_filename;

                if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $destination)) {
                    $pic_url = 'uploads/' . $new_filename;

                    // Update database
                    $stmt = mysqli_prepare($conn, "UPDATE user SET pic_url = ? WHERE ID = ?");
                    mysqli_stmt_bind_param($stmt, "si", $pic_url, $user_id);

                    if (mysqli_stmt_execute($stmt)) {
                        // Insert log into account_log table
                        $log_stmt = mysqli_prepare($conn, "INSERT INTO account_log (operation_status, admin_id, user_id, timestamp) VALUES (?, ?, ?, ?)");
                        $operation_status = 'Profile_Picture_Update';
                        $timestamp = date("Y-m-d H:i:s");

                        mysqli_stmt_bind_param($log_stmt, "sssi", $operation_status, $admin_id, $user_id, $timestamp);
                        mysqli_stmt_execute($log_stmt);
                        mysqli_stmt_close($log_stmt);

                        $upload_success = true;
                        $message = "Foto profil berhasil diperbarui!";
                        $current_pic = $pic_url; // Update current picture
                    } else {
                        $message = "Gagal memperbarui database.";
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    $message = "Gagal mengunggah file.";
                }
            }
        } else {
            $message = "Terjadi kesalahan saat mengunggah file.";
        }
    } else {
        $message = "Silakan pilih file foto.";
    }
    mysqli_close($conn);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Foto Profil Pengguna</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0f9f5;
            padding: 40px;
        }
        .container {
            max-width: 600px;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .current-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            margin: 20px auto;
            display: block;
            object-fit: cover;
        }
        .btn-primary {
            background-color: #0d2660;
            border-color: #0d2660;
        }
        .btn-primary:hover {
            background-color: #3c5998;
            border-color: #3c5998;
        }
        .alert {
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2 class="text-center mb-4">Ganti Foto Profil Pengguna</h2>
        
        <?php if (isset($message) && !empty($message)): ?>
            <div class="alert alert-<?php echo $upload_success ? 'success' : 'danger'; ?> text-center">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="text-center">
            <img src="<?php echo htmlspecialchars($current_pic); ?>" alt="Current Profile Picture" class="current-photo" id="profilePreview">
            <p class="mt-2">Foto Profil Saat Ini</p>
        </div>

        <form method="POST" enctype="multipart/form-data" class="mt-4">
            <div class="form-group">
                <label for="profile_picture">Pilih Foto Baru:</label>
                <input type="file" class="form-control-file" id="profile_picture" name="profile_picture" accept="image/*" required onchange="previewImage(event)">
                <small class="form-text text-muted">Format yang diizinkan: JPG, JPEG, PNG, GIF</small>
            </div>
            
            <div class="text-center mt-4">
                <button type="submit" name="update_photo" class="btn btn-primary">Update Foto</button>
                <a href="user_management.php" class="btn btn-secondary ml-2">Kembali</a>
            </div>
        </form>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.3/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        function previewImage(event) {
            const input = event.target;
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('profilePreview');
                    preview.src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>
