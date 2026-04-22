<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: index.php");
    exit();
}

// Get the admin username from the session
$admin_username = isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'Admin';

// Initialize variables for messages
$success_message = "";
$error_message = "";

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Database connection
    $conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Verify current password
    $stmt = $conn->prepare("SELECT password FROM admin WHERE username = ?");
    $stmt->bind_param("s", $admin_username);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();

    if ($result->num_rows === 1 && password_verify($current_password, $admin['password'])) {
        // Verify new password requirements
        if (strlen($new_password) < 8) {
            $error_message = "New password must be at least 8 characters long";
        } elseif ($new_password !== $confirm_password) {
            $error_message = "New passwords do not match";
        } else {
            // Hash the new password using Argon2id
            $password_hash = password_hash($new_password, PASSWORD_ARGON2ID, [
                'memory_cost' => 65536,    // 64MB
                'time_cost'   => 4,        // 4 iterations
                'threads'     => 1         // 1 thread
            ]);

            // Update password in database
            $update_stmt = $conn->prepare("UPDATE admin SET password = ? WHERE username = ?");
            $update_stmt->bind_param("ss", $password_hash, $admin_username);
            
            if ($update_stmt->execute()) {
                $success_message = "Password successfully updated";
            } else {
                $error_message = "Error updating password";
            }
            $update_stmt->close();
        }
    } else {
        $error_message = "Current password is incorrect";
    }

    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - Admin Dashboard</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f7f9;
        }

        .sidebar {
        position: fixed;
      top: 0;
      left: 0;
      height: 120vh;
      width: 215px;
      background: linear-gradient(180deg, #2C3E50 0%, #3498DB 100%);
      color: #fff;
      transition: transform 0.3s ease;
      z-index: 1000;
      box-shadow: 4px 0 10px rgba(0, 0, 0, 0.1);
        }

        .nav-link {
      color: rgba(255, 255, 255, 0.8) !important;
      padding: 0.8rem 1.5rem;
      display: flex;
      align-items: center;
      transition: all 0.3s ease;
    }

    .nav-link:hover {
      color: #fff !important;
      background: rgba(255, 255, 255, 0.1);
      transform: translateX(5px);
    }

    .nav-link.active {
      background: rgba(255, 255, 255, 0.2);
      color: #fff !important;
      font-weight: 600;
    }

    /* Icons in sidebar */
    .feather {
      width: 20px;
      height: 20px;
      margin-right: 10px;
    }

    .main-content {
      margin-left: 250px;
      padding: 2rem;
      transition: margin-left 0.3s ease;
    }

    /* Toggle button */
    .sidebar-toggle {
      display: none;
      position: fixed;
      top: 1rem;
      left: 1rem;
      z-index: 1050;
      background: #3498DB;
      color: #fff;
      border: none;
      padding: 0.5rem;
      border-radius: 4px;
      cursor: pointer;
      transition: all 0.3s ease;
    }
    .sidebar-heading {
      padding: 1.2rem;
      color: #fff;
      font-size: 1.2rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 1px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .sidebar-toggle:hover {
      background: #2980B9;
    }

    .sidebar.active {
      transform: translateX(0);
    }

    .sidebar-sticky {
      padding-top: 1.5rem;
    }

    .sidebar .nav-link {
      color: rgba(255, 255, 255, 0.8) !important;
      padding: 0.8rem 1.5rem;
      display: flex;
      align-items: center;
      transition: all 0.3s ease;
    }

    .sidebar .nav-link:hover {
      color: #fff !important;
      background: rgba(255, 255, 255, 0.1);
      transform: translateX(5px);
    }

    /* Sidebar icons */
    .feather {
      width: 20px;
      height: 20px;
      margin-right: 10px;
    }

        .password-form {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 2rem;
            margin-top: 2rem;
        }

        .password-form h2 {
            color: #333;
            margin-bottom: 1.5rem;
        }

        .form-control {
            border-radius: 4px;
            border: 1px solid #ddd;
            padding: 0.75rem;
        }

        .btn-change-password {
            background-color: #007bff;
            border: none;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-change-password:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
        }

        .alert {
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0f2f5;
            color: #333;
        }

        .sidebar {
            background-color: #fff;
            border-right: 1px solid #ddd;
            height: 100vh;
        }

        .password-form {
            background-color: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
            padding: 2rem;
            margin-top: 2rem;
            transition: all 0.3s ease-in-out;
        }

        .password-form:hover {
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
            transform: translateY(-3px);
        }

        .password-form h2 {
            color: #333;
            margin-bottom: 1.5rem;
            font-weight: 600;
        }

        .form-control {
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 0.85rem;
            font-size: 1rem;
            transition: all 0.3s ease-in-out;
        }

        .form-control:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.2);
        }

        .form-group label {
            font-weight: 500;
            font-size: 1rem;
            color: #555;
        }

        .btn-change-password {
            background-color: #007bff;
            border: none;
            padding: 0.85rem 1.75rem;
            font-weight: 500;
            font-size: 1rem;
            border-radius: 8px;
            transition: background-color 0.3s ease;
        }

        .btn-change-password:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
        }

        .alert {
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }

        .form-text {
            font-size: 0.85rem;
            color: #777;
        }
        h1, h3 {
      color: #343a40;
    }

    h3 {
      margin-top: 10px;
      font-weight: 300;
    }

    @media (max-width: 768px) {
      .sidebar {
        transform: translateX(-100%);
      }
      .sidebar.active {
        transform: translateX(0);
      }

      .main-content {
        margin-left: 0;
        padding-top: 4rem;
      }
      
      .sidebar-toggle.hidden {
        display: none;
      }
      .sidebar-toggle {
        display: block;
      }


      .sidebar-toggle {
        display: block;
        position: fixed;
        top: 1rem;
        left: 1rem;
        z-index: 1050;
        background: #3498DB;
        color: #fff;
        border: none;
        padding: 0.5rem;
        border-radius: 4px;
        cursor: pointer;
        transition: all 0.3s ease;
      }

      .sidebar-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        z-index: 999;
      }

      .sidebar.active + .sidebar-overlay {
        display: block;
      }
    }

    /* Overlay fade-in animation */
    .sidebar-overlay.active {
      display: block;
    }

    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
    <!-- Sidebar Toggle Button -->
<button class="sidebar-toggle" id="sidebarToggle">
  <i data-feather="menu"></i>
</button>

<!-- Sidebar Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar -->
<nav class="sidebar" id="sidebar">
  <div class="sidebar-sticky">
    <h4 class="sidebar-heading p-3">Admin Dashboard</h4>
    <ul class="nav flex-column">
      <li class="nav-item">
        <a class="nav-link" href="admin_page.php">
          <span data-feather="home"></span> Dashboard
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="user_management.php">
          <span data-feather="user"></span> Manage User
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="analyze.php">
          <span data-feather="pie-chart"></span>Voting Result
        </a>
      </li>
      <li class="nav-item">
          <a class="nav-link" href="add_question.php">
              <span data-feather="hard-drive"></span>
              Manajemen File
          </a>
        </li>
      <li class="nav-item">
        <a class="nav-link" href="add_voting.php">
          <span data-feather="calendar"></span> Add Event
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link active" href="admin_changepass.php">
          <span data-feather="key"></span> Change Password
        </a>
      </li>
      <li class="nav-item">
              <a class="nav-link" href="user_request.php">
                <span data-feather="user-check"></span>
                Request User
              </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="logout.php">
          <span data-feather="log-out"></span> Logout
        </a>
      </li>
    </ul>
  </div>
</nav>

            <!-- Main content -->
            <main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Change Password</h1>
                    <h3>Welcome, <?php echo htmlspecialchars($admin_username); ?></h3>
                </div>

                <div class="row justify-content-center">
                    <div class="col-md-8">
                        <div class="password-form">
                            <?php if ($success_message): ?>
                                <div class="alert alert-success" role="alert">
                                    <?php echo htmlspecialchars($success_message); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($error_message): ?>
                                <div class="alert alert-danger" role="alert">
                                    <?php echo htmlspecialchars($error_message); ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                                <div class="form-group">
                                    <label for="current_password">Current Password</label>
                                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                                </div>

                                <div class="form-group">
                                    <label for="new_password">New Password</label>
                                    <input type="password" class="form-control" id="new_password" name="new_password" required>
                                    <small class="form-text text-muted">Password must be at least 8 characters long</small>
                                </div>

                                <div class="form-group">
                                    <label for="confirm_password">Confirm New Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>

                                <button type="submit" class="btn btn-primary btn-change-password">Change Password</button>
                            </form>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://unpkg.com/feather-icons"></script>
    <script>
        feather.replace();

        const sidebar = document.getElementById('sidebar');
  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebarOverlay = document.getElementById('sidebarOverlay');

  // Toggle sidebar and overlay
  function toggleSidebar() {
    sidebar.classList.toggle('active');
    sidebarOverlay.classList.toggle('active');
  

    // Hide the sidebar toggle button when sidebar is active
    sidebarToggle.classList.toggle('hidden', sidebar.classList.contains('active'));
  }


  // Event listeners for sidebar toggle
  sidebarToggle.addEventListener('click', toggleSidebar);
  sidebarOverlay.addEventListener('click', toggleSidebar);

  // Automatically close sidebar on window resize if width > 768px
  window.addEventListener('resize', () => {
    if (window.innerWidth > 768) {
      sidebar.classList.remove('active');
      sidebarOverlay.classList.remove('active');
      sidebarToggle.classList.remove('hidden');  
    }
  });
    </script>
</body>
</html>