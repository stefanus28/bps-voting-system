<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['login']) || $_SESSION['login'] != 1) {
    header("Location: index.php");
    exit();
}

// Get the username, pic_url, and user ID from the session
$username = isset($_SESSION['user']) ? $_SESSION['user'] : 'Guest';
$user_pic = isset($_SESSION['user_pic']) ? $_SESSION['user_pic'] : 'download.jpeg';
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

// Database connection with error handling
try {
    $conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
} catch (Exception $e) {
    die("Database connection error. Please try again later.");
}

// Fetch user status and jabatan with error handling
try {
    $stmt = $conn->prepare("SELECT status, jabatan, quote FROM user WHERE ID = ?");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("i", $user_id);
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    $user_data = $result->fetch_assoc();
    
    if (!$user_data) {
        throw new Exception("User data not found");
    }
    
    $user_status = $user_data['status'];
    $user_jabatan = $user_data['jabatan'];
    $current_quote = $user_data['quote'];
    $stmt->close();
} catch (Exception $e) {
    die("Error fetching user data: " . $e->getMessage());
}

// Check for existing request
$pending_request = null;
try {
    $check_stmt = $conn->prepare("SELECT id, content, approved_by, timestamp FROM request WHERE user_id = ? AND request_type = 'quote' ORDER BY timestamp DESC LIMIT 1");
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
            header("Location: tambah_kata.php");
            exit();
        }
        $delete_stmt->close();
    } catch (Exception $e) {
        $message = "Error deleting request: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Handle form submission for new quote
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quote'])) {
    try {
        $new_quote = isset($_POST['quote']) ? trim($_POST['quote']) : '';
        
        // Enhanced validation
        if (empty($new_quote)) {
            throw new Exception("Kata mutiara tidak boleh kosong!");
        }
        
        if (strlen($new_quote) > 500) {
            throw new Exception("Kata mutiara terlalu panjang (maksimal 500 karakter)");
        }
        
        if (strlen($new_quote) < 10) {
            throw new Exception("Kata mutiara terlalu pendek (minimal 10 karakter)");
        }
        
        // Check if user can submit new request
        if ($pending_request && $pending_request['approved_by'] === null) {
            throw new Exception("Anda sudah memiliki permintaan quote yang menunggu persetujuan.");
        }
        
        // Begin transaction
        $conn->begin_transaction();
        
        // Insert the quote request
        $request_stmt = $conn->prepare("INSERT INTO request (request_type, content, user_id, approved_by, timestamp) VALUES ('quote', ?, ?, NULL, NOW())");
        if (!$request_stmt) {
            throw new Exception("Error preparing insert statement: " . $conn->error);
        }

        $request_stmt->bind_param("si", $new_quote, $user_id);
        if (!$request_stmt->execute()) {
            throw new Exception("Error inserting request: " . $request_stmt->error);
        }
        
        // Commit transaction
        $conn->commit();
        
        $message = "Permintaan kata mutiara telah dikirim dan menunggu persetujuan admin.";
        $messageType = "success";
        
        $request_stmt->close();
        
        // Redirect to refresh the page and show updated status
        header("Location: tambah_kata.php");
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
    <title>Tambah Kata Mutiara - Voting System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <script src="https://unpkg.com/feather-icons"></script>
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
            left: -250px;
            top: 0;
            padding: 30px 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            transition: left 0.3s ease;
            z-index: 1000;
        }

        .sidebar.active {
            left: 0;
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
        }

        .sidebar a:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .sidebar a i {
            margin-right: 10px;
        }

        .content {
            transition: margin-left 0.3s ease;
            padding: 20px;
        }

        @media (min-width: 992px) {
            .sidebar {
                left: 0;
            }
            .content {
                margin-left: 270px;
                padding: 40px;
            }
            .mobile-nav {
                display: none;
            }
        }

        .mobile-nav {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: #0d2660;
            padding: 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 999;
        }

        .mobile-nav button {
            background: none;
            border: none;
            color: white;
            padding: 0.5rem;
            cursor: pointer;
        }

        .mobile-nav .back-btn {
            display: flex;
            align-items: center;
            color: white;
            text-decoration: none;
        }

        .mobile-nav .back-btn i {
            margin-right: 8px;
        }

        .quote-form {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            max-width: 800px;
            margin: 0 auto;
        }

        .mobile-padding {
            padding-top: 70px;
        }

        @media (max-width: 991px) {
            .content {
                margin-left: 0;
            }
        }

        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        .overlay.active {
            display: block;
        }
    </style>
</head>
<body>
<div class="mobile-nav">
        <button id="toggleSidebar" aria-label="Toggle Sidebar">
            <i data-feather="menu"></i>
        </button>
        <a href="polling_page.php" class="back-btn">
            <i data-feather="arrow-left"></i>
            <span>Back</span>
        </a>
        <div style="width: 24px"></div>
    </div>
    <div class="overlay" id="overlay"></div>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($user_pic); ?>" alt="Profile Picture">
            <h5><?php echo htmlspecialchars($username); ?></h5>
            <p style="color: white;"><?php echo htmlspecialchars($user_jabatan); ?></p>
        </div>
        <div>
            <a href="polling_page.php">
                <i data-feather="home"></i> Kembali ke Beranda
            </a>
            <a href="#" data-toggle="modal" data-target="#changePasswordModal">
                <i data-feather="key"></i> Ganti Password
            </a>
            <a href="#">
                <i data-feather="mail"></i> Hubungi Admin
            </a>
            <a href="logout.php">
                <i data-feather="log-out"></i> Logout
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="content">
        <br>
        <br>
        <br>
        <h2 class="mb-4">Tambah Kata Mutiara</h2>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>

        <?php if ($pending_request): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Status Permintaan Terakhir</h5>
                </div>
                <div class="card-body">
                    <p><strong>Konten:</strong> <?php echo htmlspecialchars($pending_request['content']); ?></p>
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
                            <button type="submit" name="delete_request" class="btn btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus permintaan ini?')">
                                Hapus Permintaan
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!$pending_request || $pending_request['approved_by'] !== null): ?>
            <form method="POST" action="" id="quoteForm" onsubmit="return validateForm()">
                <div class="form-group">
                    <label for="quote">Kata Mutiara Baru:</label>
                    <textarea 
                        class="form-control" 
                        id="quote" 
                        name="quote" 
                        rows="4" 
                        required 
                        minlength="10"
                        maxlength="500"
                        placeholder="Tuliskan kata mutiara Anda di sini... (Memerlukan persetujuan admin)"
                    ><?php echo isset($_POST['quote']) ? htmlspecialchars($_POST['quote']) : ''; ?></textarea>
                    <small class="form-text text-muted">
                        Minimal 10 karakter, maksimal 500 karakter. Kata mutiara Anda akan ditampilkan setelah mendapat persetujuan dari admin.
                    </small>
                    <div id="charCount" class="text-muted mt-2">
                        Karakter tersisa: 500
                    </div>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Kirim Permintaan</button>
                    <a href="polling_page.php" class="btn btn-secondary">Kembali</a>
                </div>
            </form>
        <?php else: ?>
            <div class="alert alert-info">
                Anda memiliki permintaan yang sedang menunggu persetujuan. Silakan tunggu atau hapus permintaan yang ada untuk membuat permintaan baru.
            </div>
        <?php endif; ?>
<script>
     feather.replace();

        // Sidebar Toggle Functionality
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('toggleSidebar');
        const overlay = document.getElementById('overlay');
        const content = document.querySelector('.content');

        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        });

        overlay.addEventListener('click', () => {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });

        // Close sidebar on window resize if in mobile view
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 992) {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            }
        });
    document.getElementById('quote').addEventListener('input', function() {
    const maxLength = 500;
    const remaining = maxLength - this.value.length;
    document.getElementById('charCount').textContent = `Karakter tersisa: ${remaining}`;
});

function validateForm() {
    const quote = document.getElementById('quote').value.trim();
    if (quote.length < 10) {
        alert('Kata mutiara terlalu pendek (minimal 10 karakter)');
        return false;
    }
    if (quote.length > 500) {
        alert('Kata mutiara terlalu panjang (maksimal 500 karakter)');
        return false;
    }
    return true;
}
</script>
    <script src="https://kit.fontawesome.com/a076d05399.js"></script>
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.3/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>