<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: index.php");
    exit();
}

// Function to get file size in human readable format
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

// Function to safely get current directory
function getCurrentPath() {
    $current_path = isset($_GET['path']) ? $_GET['path'] : '';
    // Remove any parent directory references for security
    $current_path = str_replace('..', '', $current_path);
    $current_path = trim($current_path, '/');
    return $current_path;
}

// Function to get breadcrumb array
function getBreadcrumbs($path) {
    $breadcrumbs = [];
    $parts = explode('/', $path);
    $current = '';
    
    // Add home
    $breadcrumbs[] = ['name' => 'Home', 'path' => ''];
    
    // Add each part
    foreach ($parts as $part) {
        if ($part != '') {
            $current .= ($current ? '/' : '') . $part;
            $breadcrumbs[] = ['name' => $part, 'path' => $current];
        }
    }
    
    return $breadcrumbs;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management Dashboard</title>
    
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
       /* Previous styles remain the same */
       .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 120vh;
            width: 200px;
            background: linear-gradient(180deg, #2C3E50 0%, #3498DB 100%);
            color: #fff;
            transition: transform 0.3s ease;
            z-index: 1000;
            box-shadow: 4px 0 10px rgba(0, 0, 0, 0.1);
    }

    .sidebar-heading {
        padding: 1.5rem;
        color: #fff;
        font-size: 1rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .nav-link {
            color: rgba(255, 255, 255, 0.8) !important;
            padding: 0.8rem 1.5rem;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
    }

    .nav-link:hover{
            color: #fff !important;
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
        }

    .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            color: #fff !important;
            font-weight: 600;
    }

    .feather {
      width: 20px;
      height: 20px;
      margin-right: 10px;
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
      padding: 1.5rem;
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

    .btn {
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .btn:hover {
      transform: translateY(-3px);
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }

    .main-content {
      margin-left: 250px;
      padding: 2rem;
      transition: margin-left 0.3s ease;
    }

        
        /* Add new styles for file listing */
        .file-list {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 20px;
            margin-top: 20px;
        }

        .file-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .file-item:last-child {
            border-bottom: none;
        }

        .file-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .download-btn {
            padding: 5px 15px;
            border-radius: 4px;
            background-color: #7a57d1;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .download-btn:hover {
            background-color: #6445b8;
            color: white;
            text-decoration: none;
        }
        .file-list {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 20px;
            margin-top: 20px;
        }

        .file-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .file-item:last-child {
            border-bottom: none;
        }

        .file-info {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
        }

        .file-name {
            flex: 1;
        }

        .download-btn {
            padding: 5px 15px;
            border-radius: 4px;
            background-color: #7a57d1;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .download-btn:hover {
            background-color: #6445b8;
            color: white;
            text-decoration: none;
        }

        .folder-link {
            color: #7a57d1;
            text-decoration: none;
        }

        .folder-link:hover {
            color: #6445b8;
            text-decoration: none;
        }

        .breadcrumb {
            background-color: transparent;
            padding-left: 0;
        }

        .type-icon {
            width: 24px;
            text-align: center;
            margin-right: 10px;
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

    /* Overlay fade-in animation */
    .sidebar-overlay.active {
      display: block;
    }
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
          <a class="nav-link active" href="add_question.php">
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
        <a class="nav-link" href="admin_changepass.php">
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
            
            <main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Backup Files</h1>
                </div>

                <?php
                $current_path = getCurrentPath();
                $full_path = rtrim('backup/' . $current_path, '/');
                $breadcrumbs = getBreadcrumbs($current_path);
                ?>

                <!-- Breadcrumb navigation -->
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <?php foreach ($breadcrumbs as $index => $crumb): ?>
                            <?php if ($index === array_key_last($breadcrumbs)): ?>
                                <li class="breadcrumb-item active"><?php echo htmlspecialchars($crumb['name']); ?></li>
                            <?php else: ?>
                                <li class="breadcrumb-item">
                                    <a href="?path=<?php echo urlencode($crumb['path']); ?>"><?php echo htmlspecialchars($crumb['name']); ?></a>
                                </li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ol>
                </nav>

                <div class="file-list">
                    <?php
                    // Check if directory exists
                    if (!file_exists($full_path)) {
                        echo '<div class="alert alert-warning">Directory not found!</div>';
                    } else {
                        // Get all files and directories
                        $items = scandir($full_path);
                        $items = array_diff($items, array('.', '..'));
                        
                        // Separate directories and files
                        $directories = array();
                        $files = array();
                        
                        foreach ($items as $item) {
                            $item_path = $full_path . '/' . $item;
                            if (is_dir($item_path)) {
                                $directories[] = $item;
                            } else {
                                $files[] = $item;
                            }
                        }
                        
                        // Sort directories and files
                        sort($directories);
                        sort($files);
                        
                        if (empty($directories) && empty($files)) {
                            echo '<div class="alert alert-info">This folder is empty.</div>';
                        } else {
                            // Display directories first
                            foreach ($directories as $dir) {
                                $dir_path = ($current_path ? $current_path . '/' : '') . $dir;
                                echo '<div class="file-item">';
                                echo '<div class="file-info">';
                                echo '<span class="type-icon" data-feather="folder"></span>';
                                echo '<a href="?path=' . urlencode($dir_path) . '" class="folder-link">' . htmlspecialchars($dir) . '</a>';
                                echo '</div>';
                                echo '</div>';
                            }
                            
                            // Then display files
                            foreach ($files as $file) {
                                $filepath = $full_path . '/' . $file;
                                $filesize = filesize($filepath);
                                $modified = date("Y-m-d H:i:s", filemtime($filepath));
                                
                                echo '<div class="file-item">';
                                echo '<div class="file-info">';
                                echo '<span class="type-icon" data-feather="file"></span>';
                                echo '<div class="file-name">';
                                echo '<div>' . htmlspecialchars($file) . '</div>';
                                echo '<small class="text-muted">Size: ' . formatFileSize($filesize) . ' | Modified: ' . $modified . '</small>';
                                echo '</div>';
                                echo '</div>';
                                echo '<a href="download.php?path=' . urlencode($current_path) . '&file=' . urlencode($file) . '" class="download-btn">';
                                echo '<span data-feather="download"></span> Download';
                                echo '</a>';
                                echo '</div>';
                            }
                        }
                    }
                    ?>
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