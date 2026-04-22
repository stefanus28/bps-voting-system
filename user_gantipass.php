<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['login']) || $_SESSION['login'] != 1) {
    header("Location: index.php");
    exit();
}

// Get the username and pic_url from the session
$username = isset($_SESSION['user']) ? $_SESSION['user'] : 'Guest';
$user_pic = isset($_SESSION['user_pic']) ? $_SESSION['user_pic'] : 'download.jpeg';
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

// Database connection
$conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch user status and jabatan
$stmt = $conn->prepare("SELECT status, jabatan FROM user WHERE ID = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();
$user_status = $user_data['status'];
$user_jabatan = $user_data['jabatan'];
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Password</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <script src="https://unpkg.com/feather-icons"></script>

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0f9f5;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }
        
        /* Responsive sidebar */
        .sidebar {
            width: 250px;
            height: 100vh;
            background: linear-gradient(180deg, #0d2660, #3c5998);
            position: fixed;
            left: 0;
            top: 0;
            padding: 20px 15px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            z-index: 1000;
        }

        /* Mobile sidebar adjustments */
        @media (max-width: 991px) {
            .sidebar {
                width: 200px;
                transform: translateX(-200px);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .content {
                margin-left: 0 !important;
                padding: 20px !important;
            }
        }

        /* Extremely small screens */
        @media (max-width: 375px) {
            .sidebar {
                width: 180px;
                transform: translateX(-180px);
            }
            
            .content {
                padding: 15px !important;
            }
        }

        .sidebar .user-info {
            text-align: center;
        }

        .sidebar img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin-bottom: 10px;
            object-fit: cover;
        }

        @media (max-width: 414px) {
            .sidebar img {
                width: 60px;
                height: 60px;
            }
        }

        .sidebar h5 {
            font-weight: 600;
            color: white;
            margin-bottom: 15px;
            font-size: 1rem;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            font-size: 0.9rem;
            margin-bottom: 15px;
            color: white;
            text-decoration: none;
            padding: 8px;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }

        .sidebar a i {
            margin-right: 8px;
            font-size: 0.9rem;
        }

        /* Main content area */
        .content {
            margin-left: 250px;
            padding: 30px;
            transition: margin-left 0.3s ease;
        }

        /* Password card adjustments */
        .password-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            padding: 25px;
            max-width: 400px;
            margin: 0 auto;
            width: 100%;
        }

        @media (max-width: 414px) {
            .password-card {
                padding: 20px;
            }
        }

        .password-card h3 {
            color: #0d2660;
            margin-bottom: 25px;
            text-align: center;
            font-size: 1.5rem;
        }

        .form-group label {
            color: #0d2660;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .form-control {
            font-size: 0.9rem;
        }

        .btn-submit {
            background-color: #0d2660;
            color: white;
            padding: 8px 25px;
            border: none;
            border-radius: 5px;
            font-size: 0.9rem;
            transition: transform 0.2s;
        }

        /* Menu toggle button for mobile */
        .menu-toggle {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1001;
            background: #0d2660;
            color: white;
            border: none;
            padding: 8px;
            border-radius: 5px;
        }

        @media (max-width: 991px) {
            .menu-toggle {
                display: block;
            }
        }

        #passwordError {
            display: none;
            margin-top: 15px;
            font-size: 0.9rem;
        }
        .menu-toggle {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1001;
            background: #0d2660;
            color: white;
            border: none;
            padding: 8px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .menu-toggle:hover {
            background: #3c5998;
        }

        .menu-toggle i {
            stroke-width: 2.5;
            width: 24px;
            height: 24px;
        }

        .sidebar a i {
            stroke-width: 2;
            width: 18px;
            height: 18px;
            margin-right: 10px;
        }

        @media (max-width: 991px) {
            .menu-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
<button class="menu-toggle" id="menuToggle">
        <i data-feather="menu"></i>
    </button>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="user-info">
            <img src="<?php echo htmlspecialchars($user_pic); ?>" alt="Profile Picture">
            <h5><?php echo htmlspecialchars($username); ?></h5>
            <p style="color: white;"><?php echo htmlspecialchars($user_jabatan); ?></p>
        </div>
        <div>
            <a href="polling_page.php">
                <i data-feather="home"></i> Kembali ke Polling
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
        <div class="password-card">
            <h3>Ganti Password</h3>
            <form id="changePasswordForm">
                <div class="form-group">
                    <label for="newPassword">Password Baru</label>
                    <input type="password" class="form-control" id="newPassword" name="newPassword" required>
                </div>
                <div class="form-group">
                    <label for="confirmPassword">Konfirmasi Password</label>
                    <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" required>
                </div>
                <div class="alert alert-danger" id="passwordError"></div>
                <div class="text-center">
                    <button type="submit" class="btn btn-submit">Ganti Password</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://kit.fontawesome.com/a076d05399.js"></script>
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.3/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
         feather.replace();
         document.getElementById('menuToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });

        // Close sidebar when clicking outside
        document.addEventListener('click', function(event) {
            const sidebar = document.querySelector('.sidebar');
            const menuToggle = document.getElementById('menuToggle');
            
            if (!sidebar.contains(event.target) && !menuToggle.contains(event.target) && sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
            }
        });
        document.getElementById('changePasswordForm').addEventListener('submit', function(event) {
    event.preventDefault();

    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    const errorContainer = document.getElementById('passwordError');
    
    // Check if passwords match
    if (newPassword !== confirmPassword) {
        errorContainer.textContent = 'Password dan konfirmasi password tidak cocok.';
        errorContainer.style.display = 'block';
        return;
    }

    // Hide error if validation passes
    errorContainer.style.display = 'none';

    // Send password update request via AJAX
    const formData = new FormData();
    formData.append('newPassword', newPassword);

    fetch('change_password.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            alert('Password berhasil diubah!');
            window.location.href = 'polling_page.php';
        } else {
            errorContainer.textContent = data.message || 'Terjadi kesalahan. Silakan coba lagi.';
            errorContainer.style.display = 'block';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        errorContainer.textContent = 'Terjadi kesalahan pada server. Silakan coba lagi nanti.';
        errorContainer.style.display = 'block';
    });
});
    </script>
</body>
</html>