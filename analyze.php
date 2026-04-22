<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: index.php");
    exit();
}

// Establish MySQLi connection
$conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch users and their total scores
$sql = "
    SELECT u.ID, u.username, u.pic_url, u.jabatan, COALESCE(SUM(vl.score_given), 0) AS total_score
    FROM user u
    LEFT JOIN vote_log vl ON u.ID = vl.choosen_id
    GROUP BY u.ID
    ORDER BY total_score DESC;
";

$result = $conn->query($sql);

if (!$result) {
    die("Query failed: " . $conn->error);
}

$users = $result->fetch_all(MYSQLI_ASSOC);

// Find the highest scoring candidate
$highest_score_user = null;
if (!empty($users)) {
    $highest_score_user = $users[0];
}


// Fetch voting log data with joins to get user names
$voteLogSql = "
    SELECT vl.id, u1.username AS voter_name, u1.jabatan AS voter_jabatan, 
           u2.username AS candidate_name, u2.jabatan AS candidate_jabatan, 
           vl.score_given, vl.timestamp
    FROM vote_log vl
    JOIN user u1 ON vl.user_id = u1.ID
    JOIN user u2 ON vl.choosen_id = u2.ID
    ORDER BY vl.timestamp DESC;
";

$voteLogResult = $conn->query($voteLogSql);

if (!$voteLogResult) {
    die("Query failed: " . $conn->error);
}
$voteLogs = $voteLogResult->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management Dashboard</title>
    <!-- Google Fonts for Modern Typography -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    
    <!-- Bootstrap and Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        /* General Font Styling */
        body {
            background-color: #EBF2E3;
            font-family: 'Poppins', sans-serif;
            color: #333;
        }

        h1, h2, h3, h4, h5 {
            font-weight: 600;
        }

        p, td, th {
            font-weight: 300;
        }

        .sidebar {
            position: fixed;
      top: 0;
      left: 0;
      height: 100vh;
      width: 200px;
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

    .feather {
      width: 20px;
      height: 20px;
      margin-right: 10px;
    }

    .main {
      margin-left: 300px;
      padding: 2rem;
      transition: margin-left 0.3s ease;
    }


        /* Top Scorer Card with Blue Gradient */
        .top-scorer-card {
            background: linear-gradient(180deg, #2C3E50 0%, #3498DB 100%);
            color: white;
            border-radius: 1rem;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            padding: 25px;
        }

        .top-scorer-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid white;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        /* Enhanced User Card Hover */
        .user-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            border-radius: 0.75rem;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            background-color: #fff;
        }

        .user-card:hover {
            transform: translateY(-10px) scale(1.02);  /* Added scale effect */
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);  /* Stronger shadow */
        }

        .user-card img {
            height: 140px;
            object-fit: cover;
        }

        .score-badge {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            color: white;
            padding: 0.4rem 1rem;
            border-radius: 2rem;
            font-weight: 600;
            font-size: 14px;
        }

        /* Search Bar */
        .search-container {
            position: relative;
            max-width: 500px;
            margin-bottom: 2rem;
        }

        .search-container .bi-search {
            position: absolute;
            top: 50%;
            left: 1rem;
            transform: translateY(-50%);
            color: #6c757d;
        }

        .search-input {
            padding-left: 2.5rem;
            border-radius: 2rem;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }

        .no-results {
            text-align: center;
            padding: 2rem;
            color: #6c757d;
            background-color: white;
            border-radius: 0.75rem;
            margin-top: 1rem;
        }

        .hidden {
            display: none !important;
        }

        /* Table Styling */
        .table-responsive {
            margin-top: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #fff;
        }

        thead th {
            background-color: #0d6efd;
            color: #fff;
            text-align: left;
            padding: 12px;
        }

        tbody tr {
            border-bottom: 1px solid #dee2e6;
        }

        tbody tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        tbody td {
            padding: 12px;
        }

        tbody tr:hover {
            background-color: #e2e6ea;
        }

        /* Pagination and Table Interaction */
        .pagination {
            justify-content: center;
            margin-top: 1.5rem;
        }

        .page-link {
            color: #0d6efd;
        }

        .page-link:hover {
            color: white;
            background-color: #0d6efd;
        }
        .custom-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        border-radius: 8px;
        overflow: hidden;
        background-color: #ffffff;
    }

    .custom-table thead {
        background-color: #007bff;
        color: white;
    }

    .custom-table th, .custom-table td {
        padding: 12px 15px;
        text-align: center;
        border-bottom: 1px solid #dee2e6;
    }

    .custom-table tbody tr:nth-child(even) {
        background-color: #f2f8ff;
    }

    .custom-table tbody tr:hover {
        background-color: #d7ebff;
    }

    .custom-table tbody tr {
        transition: background-color 0.3s ease;
    }

    /* Optional: add rounded corners to the table */
    .custom-table {
        border: 1px solid #dee2e6;
        border-radius: 10px;
    }

    /* Add soft shadow */
    .table-responsive {
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        border-radius: 10px;
        overflow: hidden;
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
        padding-top: 20px;
      }
      
      .sidebar-toggle.hidden {
        display: none;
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
        position: relative;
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
        <a class="nav-link active" href="analyze.php">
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

            <!-- Main Content -->
            <main class="col-md-9 col-lg-10 px-md-4 py-4">
                <h1 class="h2 mb-4">Analyze Voting</h1>

                <?php if ($highest_score_user): ?>
                <!-- Top Scorer Card -->
                <div class="top-scorer-card p-4 mb-5">
                    <div class="row align-items-center">
                        <div class="col-md-4 text-center">
                            <img src="<?= htmlspecialchars($highest_score_user['pic_url']) ?>" class="top-scorer-image mb-3" alt="Top Scorer">
                        </div>
                        <div class="col-md-8">
                            <h3 class="mb-2">Kandidat dengan skor tertinggi</h3>
                            <h4 class="mb-3"><?= htmlspecialchars($highest_score_user['username']) ?></h4>
                            <div class="score-badge">
                                Score: <?= $highest_score_user['total_score'] ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Search Bar -->
                <div class="search-container">
                    <i class="bi bi-search"></i>
                    <input type="text" class="form-control search-input" id="userSearch" placeholder="Search users by username..." autocomplete="off">
                </div>

                <!-- User Cards Grid -->
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4" id="userGrid">
                    <?php foreach ($users as $user): ?>
                        <div class="col user-item" data-username="<?= htmlspecialchars(strtolower($user['username'])) ?>">
                    <div class="user-card card h-100">
                        <img src="<?= htmlspecialchars($user['pic_url']) ?>" class="card-img-top" alt="<?= htmlspecialchars($user['username']) ?>">
                        <div class="card-body text-center">
                            <h5 class="card-title mb-2"><?= htmlspecialchars($user['username']) ?></h5>
                            <p class="mb-3 text-muted"><?= htmlspecialchars($user['jabatan']) ?></p> <!-- Display Jabatan Here -->
                            <span class="score-badge">
                                Score: <?= $user['total_score'] !== null ? $user['total_score'] : 0 ?>
                            </span>
                        </div>
                    </div>
                </div>
                    <?php endforeach; ?>
                </div>

                <!-- Table Section -->
   
    <div class="table-responsive" style="overflow-x: auto;">
    <h2>Voting Logs</h2>
    <table class="table custom-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama</th>
                <th>Jabatan pemilih</th>
                <th>Kandidat yang dipilih</th>
                <th>Jabatan kandidat</th>
                <th>Skor yang diberikan</th>
                <th>Waktu memilih</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($voteLogs as $log): ?>
            <tr id="vote-row-<?= htmlspecialchars($log['id']) ?>">
                <td><?= htmlspecialchars($log['id']) ?></td>
                <td><?= htmlspecialchars($log['voter_name']) ?></td>
                <td><?= htmlspecialchars($log['voter_jabatan']) ?></td>
                <td><?= htmlspecialchars($log['candidate_name']) ?></td>
                <td><?= htmlspecialchars($log['candidate_jabatan']) ?></td>
                <td><?= htmlspecialchars($log['score_given']) ?></td>
                <td><?= htmlspecialchars($log['timestamp']) ?></td>
                <td>
                    <button class="btn-reset" onclick="resetVote(<?= htmlspecialchars($log['id']) ?>)">
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        <span class="button-text">Reset Pemilihan</span>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
            </main>
        </div>
    </div>
                <!-- No Results Message -->
                <div id="noResults" class="no-results hidden">
                    <i class="bi bi-search mb-3" style="font-size: 2rem;"></i>
                    <h4>No users found</h4>
                    <p class="text-muted">Try adjusting your search term</p>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/feather-icons"></script>
    <script>
        feather.replace();
        
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('userSearch');
            const userItems = document.querySelectorAll('.user-item');
            const noResults = document.getElementById('noResults');
            const userGrid = document.getElementById('userGrid');

            searchInput.addEventListener('input', function(e) {
                const searchTerm = e.target.value.toLowerCase().trim();
                let hasResults = false;

                userItems.forEach(item => {
                    const username = item.dataset.username;
                    if (username.includes(searchTerm)) {
                        item.classList.remove('hidden');
                        hasResults = true;
                    } else {
                        item.classList.add('hidden');
                    }
                });

                // Toggle no results message
                if (hasResults) {
                    noResults.classList.add('hidden');
                    userGrid.classList.remove('hidden');
                } else {
                    noResults.classList.remove('hidden');
                    userGrid.classList.add('hidden');
                }
            });

            // Clear search on 'x' click
            searchInput.addEventListener('search', function() {
                userItems.forEach(item => item.classList.remove('hidden'));
                noResults.classList.add('hidden');
                userGrid.classList.remove('hidden');
            });
        });
        function resetVote(voteId) {
    if (!confirm('Are you sure you want to reset this vote? This action cannot be undone.')) {
        return;
    }

    const row = document.querySelector(`#vote-row-${voteId}`);
    const button = row.querySelector('.btn-reset');
    const spinner = button.querySelector('.spinner-border');
    const buttonText = button.querySelector('.button-text');

    // Disable button and show loading state
    button.disabled = true;
    spinner.style.display = 'inline-block';
    buttonText.textContent = 'Resetting...';

    fetch('reset_vote.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `vote_id=${voteId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remove the row from the table
            row.remove();
            
            // Show success message with details
            alert(`Vote reset successful!\nScore ${data.details.score_reduced} has been deducted from user ID ${data.details.user_id}.\nNew score: ${data.details.new_score}`);
            
            // Optionally refresh the page to update all scores
            location.reload();
        } else {
            throw new Error(data.error || 'Failed to reset vote');
        }
    })
    .catch(error => {
        alert('Error: ' + error.message);
        // Reset button state
        button.disabled = false;
        spinner.style.display = 'none';
        buttonText.textContent = 'Reset Pemilihan';
    });
    
}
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