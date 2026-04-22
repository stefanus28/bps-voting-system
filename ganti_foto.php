<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['login']) || $_SESSION['login'] != 1) {
    header("Location: index.php");
    exit();
}

// Get user info from session
$username = isset($_SESSION['user']) ? $_SESSION['user'] : '';
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$current_pic = isset($_SESSION['user_pic']) ? $_SESSION['user_pic'] : 'download.jpeg';

// Database connection with error handling
try {
    $conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
} catch (Exception $e) {
    die("Database connection error. Please try again later.");
}

// Check for existing request
$pending_request = null;
try {
    $check_stmt = $conn->prepare("SELECT id, content, approved_by, timestamp FROM request WHERE user_id = ? AND request_type = 'profile_picture' ORDER BY timestamp DESC LIMIT 1");
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $pending_result = $check_stmt->get_result();
    if ($pending_result->num_rows > 0) {
        $pending_request = $pending_result->fetch_assoc();
    }
    $check_stmt->close();
} catch (Exception $e) {
    die("Error checking pending requests: " . $e->getMessage());
}

// Handle delete request
if (isset($_POST['delete_request']) && isset($_POST['request_id'])) {
    try {
        $delete_stmt = $conn->prepare("DELETE FROM request WHERE id = ? AND user_id = ? AND approved_by IS NULL");
        $delete_stmt->bind_param("ii", $_POST['request_id'], $user_id);
        if ($delete_stmt->execute()) {
            // Also delete the uploaded file
            if (isset($_POST['uploaded_file']) && file_exists($_POST['uploaded_file'])) {
                unlink($_POST['uploaded_file']);
            }
            header("Location: ganti_foto.php");
            exit();
        }
        $delete_stmt->close();
    } catch (Exception $e) {
        $message = "Error deleting request: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_photo'])) {
    $upload_success = false;
    $message = '';
    $messageType = 'danger';
    
    try {
        // Check if user can submit new request
        if ($pending_request && $pending_request['approved_by'] === null) {
            throw new Exception("Anda sudah memiliki permintaan perubahan foto profil yang menunggu persetujuan.");
        }

        // Handle image upload
        if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] == UPLOAD_ERR_NO_FILE) {
            throw new Exception("Silakan pilih file foto.");
        }

        if ($_FILES['profile_picture']['error'] != UPLOAD_ERR_OK) {
            throw new Exception("Terjadi kesalahan saat mengunggah file.");
        }

        // Validate file type
        $allowed = array('jpg', 'jpeg', 'png', 'gif');
        $filename = $_FILES['profile_picture']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed)) {
            throw new Exception("Format file tidak diizinkan. Gunakan jpg, jpeg, png, atau gif.");
        }

        // Create upload directory if it doesn't exist
        $upload_dir = __DIR__ . '/uploads/pending/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Generate unique filename using user_id and timestamp
        $timestamp = time();
        $new_filename = 'pending_' . $user_id . '_' . $timestamp . '.' . $ext;
        $destination = $upload_dir . $new_filename;
        $pic_url = 'uploads/pending/' . $new_filename;
        
        if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $destination)) {
            throw new Exception("Gagal mengunggah file.");
        }

        // Begin transaction
        $conn->begin_transaction();
        
        // Insert the profile picture request
        $request_stmt = $conn->prepare("INSERT INTO request (request_type, content, user_id, file_extension, original_name, timestamp) VALUES ('profile_picture', ?, ?, ?, ?, NOW())");
        if (!$request_stmt) {
            throw new Exception("Error preparing insert statement: " . $conn->error);
        }

        $request_stmt->bind_param("siss", $pic_url, $user_id, $ext, $filename);
        if (!$request_stmt->execute()) {
            throw new Exception("Error inserting request: " . $request_stmt->error);
        }
        
        // Commit transaction
        $conn->commit();
        
        $message = "Permintaan perubahan foto profil telah dikirim dan menunggu persetujuan admin.";
        $messageType = "success";
        if ($messageType == "success") {
            $_SESSION['photo_request_submitted'] = true;
        }
        
        $request_stmt->close();
        
        // Redirect to refresh the page and show updated status
        header("Location: ganti_foto.php");
        exit();
        
    } catch (Exception $e) {
        if ($conn->connect_error === null) {
            $conn->rollback();
        }
        $message = $e->getMessage();
        $messageType = "danger";
    }
    
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Foto Profil</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
    font-family: 'Poppins', sans-serif;
    background-color: #f0f9f5;
    margin: 0;
    padding: 0;
}

.sidebar {
    width: 250px;
    height: 100vh;
    background: linear-gradient(180deg, #0d2660, #3c5998);
    position: fixed;
    left: 0;
    top: 0;
    padding: 30px 20px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
    z-index: 1000;
    transition: all 0.3s ease;
}

.sidebar .user-info {
    text-align: center;
}

.sidebar img {
    border-radius: 50%;
    width: 100px;
    height: 100px;
    margin-bottom: 10px;
    object-fit: cover;
}

.sidebar h5 {
    color: white;
    margin-bottom: 20px;
    font-size: 1.1rem;
}

.sidebar a {
    display: flex;
    align-items: center;
    color: white;
    text-decoration: none;
    padding: 10px;
    border-radius: 5px;
    margin-bottom: 10px;
    transition: background-color 0.3s;
    font-size: 0.9rem;
}

.sidebar a:hover {
    background-color: rgba(255, 255, 255, 0.1);
}

.sidebar a i {
    margin-right: 10px;
    width: 20px;
    text-align: center;
}

.content {
    margin-left: 270px;
    padding: 40px;
    transition: all 0.3s ease;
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

/* Mobile Menu Toggle */
.mobile-menu-toggle {
    display: none;
    position: fixed;
    top: 10px;
    right: 10px;
    z-index: 1001;
    background: #0d2660;
    color: white;
    border: none;
    padding: 10px;
    border-radius: 5px;
}

/* Responsive Breakpoints */
@media (max-width: 992px) {
    .content {
        margin-left: 0;
        padding: 20px;
    }
    
    .mobile-menu-toggle {
        display: block;
    }
    
    .sidebar {
        transform: translateX(-100%);
    }
    
    .sidebar.active {
        transform: translateX(0);
    }
    
    .container {
        padding: 20px;
    }
}

@media (max-width: 768px) {
    .content {
        padding: 15px;
    }
    
    .container {
        padding: 15px;
    }
    
    .sidebar {
        width: 200px;
    }
    
    .sidebar img {
        width: 80px;
        height: 80px;
    }
    
    .sidebar h5 {
        font-size: 1rem;
    }
    
    .current-photo {
        width: 120px;
        height: 120px;
    }
}

/* Specific device breakpoints */
@media (max-width: 414px) {
    .content {
        padding: 10px;
    }
    
    .container {
        padding: 12px;
    }
    
    h2 {
        font-size: 1.5rem;
    }
    
    .sidebar {
        width: 180px;
    }
    
    .sidebar a {
        font-size: 0.85rem;
        padding: 8px;
    }
    
    .current-photo {
        width: 100px;
        height: 100px;
    }
    
    .btn {
        padding: 0.375rem 0.75rem;
        font-size: 0.9rem;
    }
}

@media (max-width: 375px) {
    .container {
        padding: 10px;
    }
    
    h2 {
        font-size: 1.3rem;
    }
    
    .sidebar {
        width: 160px;
    }
    
    .sidebar img {
        width: 70px;
        height: 70px;
    }
    
    .sidebar h5 {
        font-size: 0.9rem;
    }
    
    .sidebar a {
        font-size: 0.8rem;
        padding: 6px;
    }
    
    .btn {
        font-size: 0.85rem;
    }
}

@media (max-width: 360px) {
    .content {
        padding: 8px;
    }
    
    .container {
        padding: 8px;
    }
    
    .sidebar {
        width: 150px;
    }
    
    .current-photo {
        width: 90px;
        height: 90px;
    }
    
    .form-control-file {
        font-size: 0.8rem;
    }
    
    .form-text {
        font-size: 0.75rem;
    }
}

@media (max-width: 344px) {
    .sidebar {
        width: 140px;
    }
    
    .sidebar a {
        font-size: 0.75rem;
        padding: 5px;
    }
    
    .sidebar img {
        width: 60px;
        height: 60px;
    }
    
    h2 {
        font-size: 1.2rem;
    }
    
    .btn {
        font-size: 0.8rem;
        padding: 0.25rem 0.5rem;
    }
    .back-button-container {
            display: none;
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            width: 90%;
            max-width: 300px;
            text-align: center;
            z-index: 1000;
            padding: 10px;
        }

        .back-button {
            display: inline-block;
            background-color: #0d2660;
            color: white;
            padding: 12px 24px;
            border-radius: 5px;
            text-decoration: none;
            width: 100%;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            font-weight: 500;
        }

        .back-button:hover {
            background-color: #3c5998;
            color: white;
            text-decoration: none;
        }

        /* Device-specific styles */
        @media (max-width: 414px) and (max-height: 896px) {
            .back-button-container {
                bottom: 30px;
            }
            .back-button {
                padding: 14px 28px;
                font-size: 1rem;
            }
        }

        @media (max-width: 390px) and (max-height: 844px) {
            .back-button-container {
                bottom: 25px;
            }
            .back-button {
                padding: 13px 26px;
                font-size: 0.95rem;
            }
        }

        @media (max-width: 375px) and (max-height: 667px) {
            .back-button-container {
                bottom: 20px;
            }
            .back-button {
                padding: 12px 24px;
                font-size: 0.9rem;
            }
        }

        @media (max-width: 412px) and (max-height: 915px) {
            .back-button-container {
                bottom: 28px;
            }
            .back-button {
                padding: 14px 28px;
                font-size: 1rem;
            }
        }

        @media (max-width: 360px) and (max-height: 740px) {
            .back-button-container {
                bottom: 18px;
            }
            .back-button {
                padding: 11px 22px;
                font-size: 0.85rem;
            }
        }

        @media (max-width: 344px) and (max-height: 882px) {
            .back-button-container {
                bottom: 15px;
            }
            .back-button {
                padding: 10px 20px;
                font-size: 0.8rem;
            }
        }
}
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($current_pic); ?>" alt="Profile Picture">
            <h5><?php echo htmlspecialchars($username); ?></h5>
        </div>
        <div>
            <a href="polling_page.php"><i class="fas fa-home"></i> Kembali ke Beranda</a>
            <a href="#" data-toggle="modal" data-target="#changePasswordModal"><i class="fas fa-key"></i> Ganti Password</a>
            <a href="#"><i class="fas fa-envelope"></i> Hubungi Admin</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="content">
        <div class="container">
            <h2 class="text-center mb-4">Ganti Foto Profil</h2>
            
            <?php if (isset($message) && !empty($message)): ?>
                <div class="alert alert-<?php echo $messageType; ?> text-center">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if ($pending_request): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Status Permintaan Terakhir</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <img src="<?php echo htmlspecialchars($pending_request['content']); ?>" alt="Requested Profile Picture" class="current-photo">
                        </div>
                        <p><strong>Status:</strong> 
                            <?php if ($pending_request['approved_by'] === null): ?>
                                <span class="badge badge-warning">Menunggu Persetujuan</span>
                            <?php else: ?>
                                <span class="badge badge-success">Disetujui</span>
                            <?php endif; ?>
                        </p>
                        <p><strong>Tanggal Permintaan:</strong> <?php echo date('d M Y H:i', strtotime($pending_request['timestamp'])); ?></p>
                        
                        <?php if ($pending_request['approved_by'] === null): ?>
                            <form method="POST" action="" style="display: inline;">
                                <input type="hidden" name="request_id" value="<?php echo $pending_request['id']; ?>">
                                <input type="hidden" name="uploaded_file" value="<?php echo htmlspecialchars($pending_request['content']); ?>">
                                <button type="submit" name="delete_request" class="btn btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus permintaan ini?')">
                                    Hapus Permintaan
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!$pending_request || $pending_request['approved_by'] !== null): ?>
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
                        <button type="submit" name="update_photo" class="btn btn-primary">Kirim Permintaan</button>
                        <a href="polling_page.php" class="btn btn-secondary ml-2">Kembali</a>
                    </div>
                </form>
                
            <?php else: ?>
                <div class="alert alert-info">
                    Anda memiliki permintaan yang sedang menunggu persetujuan. Silakan tunggu atau hapus permintaan yang ada untuk membuat permintaan baru.
                </div>
            <?php endif; ?>
            <div class="back-button-container" id="backButtonContainer">
                <a href="polling_page.php" class="back-button">Kembali ke Beranda</a>
    </div> 
        </div>
        
    </div>
             
    <script src="https://kit.fontawesome.com/a076d05399.js"></script>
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
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (isset($_SESSION['photo_request_submitted']) && $_SESSION['photo_request_submitted']): ?>
                document.getElementById('backButtonContainer').style.display = 'block';
                <?php unset($_SESSION['photo_request_submitted']); ?>
            <?php endif; ?>
        });
    </script>
</body>
</html>