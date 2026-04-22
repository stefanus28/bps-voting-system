<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: index.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$current_date = date('Y-m-d');
$active_event = null;
$can_add_new_event = false;

// Check for existing active event
$check_sql = "SELECT * FROM voting_events WHERE end_date >= ? ORDER BY start_date ASC LIMIT 1";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("s", $current_date);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows > 0) {
    $active_event = $result->fetch_assoc();
} else {
    // Check if the most recent event has ended
    $last_event_sql = "SELECT * FROM voting_events ORDER BY end_date DESC LIMIT 1";
    $last_event_result = $conn->query($last_event_sql);
    if ($last_event_result->num_rows > 0) {
        $last_event = $last_event_result->fetch_assoc();
        if ($current_date > $last_event['end_date']) {
            $can_add_new_event = true;
        }
    } else {
        // No events exist, so we can add a new one
        $can_add_new_event = true;
    }
}

$check_stmt->close();

// Get current year for parent folder
$year = date('Y');
$year_folder = 'backup/' . $year;

// Create year folder if it doesn't exist
if (!file_exists($year_folder)) {
    mkdir($year_folder, 0777, true);
}

// Add new download handler
if (isset($_GET['download']) && isset($_SESSION['backup_files'])) {
    $file_type = $_GET['download'];
    if (isset($_SESSION['backup_files'][$file_type])) {
        $filename = $_SESSION['backup_files'][$file_type];
        $folder = $_SESSION['backup_files']['folder'];
        $filepath = $folder . "/" . $filename;
        
        if (file_exists($filepath)) {
            header("Content-Type: application/vnd.ms-excel");
            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Pragma: no-cache");
            header("Expires: 0");
            readfile($filepath);
            exit();
        }
    }
}

// Process form submission for new event or deletion
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    if ($_POST['action'] == 'add' && $can_add_new_event) {
        $event_name = $_POST['event_name'];
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $description = $_POST['description'];

        $sql = "INSERT INTO voting_events (event_name, start_date, end_date, description) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $event_name, $start_date, $end_date, $description);

        if ($stmt->execute()) {
            $success_message = "Voting event added successfully!";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $error_message = "Error: " . $stmt->error;
        }

        $stmt->close();
    } elseif ($_POST['action'] == 'delete' && $active_event) {
        // Get winner information
        $update_winner_sql = "
        UPDATE user 
        SET win_status = 1 
        WHERE win_status = 0 
        AND score = (SELECT MAX(score) FROM (SELECT score FROM user) AS temp)
        AND NOT EXISTS (SELECT 1 FROM user WHERE win_status = 1)
        LIMIT 1
    ";
    $conn->query($update_winner_sql);
    
    // Then get the winner information
    $winner_sql = "
        SELECT u.pic_url, u.username, u.jabatan, u.score 
        FROM user u 
        WHERE u.win_status = 1
        UNION
        SELECT u.pic_url, u.username, u.jabatan, u.score 
        FROM user u 
        WHERE u.win_status = 0 
            AND u.score = (SELECT MAX(score) FROM user WHERE win_status = 0)
        LIMIT 1
    ";
    $winner_result = $conn->query($winner_sql);
    $winner = $winner_result->fetch_assoc();

        if ($winner) {
            $_SESSION['winner'] = $winner;

            // Get month name from start_date
            $start_date = new DateTime($active_event['start_date']);
            $month_name = strtolower($start_date->format('F')); // Get lowercase month name
            
            // Create month folder inside year folder
            $month_folder = $year_folder . '/' . $month_name;
            if (!file_exists($month_folder)) {
                mkdir($month_folder, 0777, true);
            }

            // Create images folder inside month folder
            $images_folder = $month_folder . '/gambar_pemenang';
            if (!file_exists($images_folder)) {
                mkdir($images_folder, 0777, true);
            }

            // Copy winner image with new name
            if ($winner['pic_url'] && file_exists($winner['pic_url'])) {
                $winner_image_path = $winner['pic_url'];
                $image_extension = pathinfo($winner_image_path, PATHINFO_EXTENSION);
                
                $sanitized_username = preg_replace('/[^a-zA-Z0-9]/', '_', $winner['username']);
                $winner_backup_filename = 'pemenang_' . $sanitized_username . '_' . date('Y-m-d') . '.' . $image_extension;
                $winner_backup_path = $images_folder . '/' . $winner_backup_filename;
                
                if (copy($winner_image_path, $winner_backup_path)) {
                    $_SESSION['winner']['backup_image'] = $winner_backup_filename;
                    $_SESSION['winner']['backup_path'] = $winner_backup_path;
                }
            }

            // Backup table names with month and year
            $table_name_log = "vote_log_" . $month_name . "_" . $year;
            $table_name_user = "voting_" . $month_name . "_" . $year;

            // Create backup table for vote_log
            $create_backup_log_sql = "CREATE TABLE IF NOT EXISTS `$table_name_log` LIKE vote_log";
            if ($conn->query($create_backup_log_sql) === false) {
                die("Error creating backup table for vote_log: " . $conn->error);
            }

            // Copy data from vote_log to backup
            $backup_log_sql = "INSERT INTO `$table_name_log` SELECT * FROM vote_log";
            if ($conn->query($backup_log_sql) === false) {
                die("Error copying vote_log data: " . $conn->error);
            }

            // Create backup table for user
            $create_backup_user_sql = "
            CREATE TABLE IF NOT EXISTS `$table_name_user` (
                ID INT PRIMARY KEY,
                pic_url VARCHAR(255),
                username VARCHAR(255),
                jabatan VARCHAR(255),
                created_by VARCHAR(255),
                vote_stat INT,
                vote_date DATE,
                status ENUM('active', 'inactive'),
                score INT,
                quote TEXT,
                vote_left INT,           /* Added column */
                win_status TINYINT(1),   /* Added column */
                visibility TINYINT(1)    /* Added column */
            )
        ";
            if ($conn->query($create_backup_user_sql) === false) {
                die("Error creating backup table for user: " . $conn->error);
            }

            // Copy user data to backup
            $backup_user_sql = "
            INSERT INTO `$table_name_user` 
            (ID, pic_url, username, jabatan, created_by, vote_stat, vote_date, status, score, quote, vote_left, win_status, visibility)
            SELECT ID, pic_url, username, jabatan, created_by, vote_stat, vote_date, status, score, quote, vote_left, win_status, visibility
            FROM user
        ";
            if ($conn->query($backup_user_sql) === false) {
                die("Error copying user data: " . $conn->error);
            }
            try {
                // Export vote_log backup to Excel with new format
                $vote_log_filename = "vote_log_" . $month_name . "_" . date('Y-m-d') . ".xls";
                $vote_log_filepath = $month_folder . "/" . $vote_log_filename;
                
                // Create vote_log Excel content with updated headers
                $vote_log_content = "ID\tNama\tJabatan pemilih\tKandidat yang dipilih\tJabatan kandidat\tStatus Pemenang\tSkor yang diberikan\tWaktu memilih\n";
                
                $voteLogSql = "
                    SELECT 
                        `$table_name_log`.id,
                        u1.username AS voter_name,
                        u1.jabatan AS voter_jabatan,
                        u2.username AS candidate_name,
                        u2.jabatan AS candidate_jabatan,
                        u2.win_status AS candidate_win_status,
                        `$table_name_log`.score_given,
                        `$table_name_log`.timestamp
                    FROM `$table_name_log`
                    JOIN user u1 ON `$table_name_log`.user_id = u1.ID
                    JOIN user u2 ON `$table_name_log`.choosen_id = u2.ID
                    ORDER BY `$table_name_log`.timestamp DESC
                ";
                $vote_log_result = $conn->query($voteLogSql);
                
                while ($row = $vote_log_result->fetch_assoc()) {
                    // Convert win_status to readable text
                    $win_status_text = ($row['candidate_win_status'] == 1) ? 'Pemenang' : 'Bukan Pemenang';
                    
                    $vote_log_content .= implode("\t", array_map(function($value) {
                        return str_replace(["\r", "\n", "\t"], [" ", " ", " "], $value);
                    }, [
                        $row['id'],
                        $row['voter_name'],
                        $row['voter_jabatan'],
                        $row['candidate_name'],
                        $row['candidate_jabatan'],
                        $win_status_text,
                        $row['score_given'],
                        $row['timestamp']
                    ])) . "\n";
                }
                file_put_contents($vote_log_filepath, $vote_log_content);
                
                // Export voting backup to Excel
                $voting_filename = "voting_" . $month_name . "_" . date('Y-m-d') . ".xls";
                $voting_filepath = $month_folder . "/" . $voting_filename;
                
                $voting_content = "ID\tpic_url\tusername\tjabatan\tcreated_by\tvote_stat\tvote_date\tstatus\tscore\tquote\tvote_left\twin_status\tvisibility\n";

                
                $voting_query = "SELECT * FROM `$table_name_user`";
                $voting_result = $conn->query($voting_query);
                
                while ($row = $voting_result->fetch_assoc()) {
                    $voting_content .= implode("\t", array_map(function($value) {
                        return str_replace(["\r", "\n", "\t"], [" ", " ", " "], $value);
                    }, $row)) . "\n";
                }
                
                file_put_contents($voting_filepath, $voting_content);

                // Store filenames in session for download
                $_SESSION['backup_files'] = [
                    'vote_log' => $vote_log_filename,
                    'voting' => $voting_filename,
                    'folder' => $month_folder
                ];

                // Empty vote_log
                $truncate_sql = "TRUNCATE TABLE vote_log";
                if ($conn->query($truncate_sql) === false) {
                    die("Error truncating vote_log: " . $conn->error);
                }

                // Reset user statuses and scores
                $reset_users_sql = "
                    UPDATE user
                    SET 
                        status = 'active',
                        vote_stat = 0,
                        score = 0,
                        win_status = 0,
                        vote_left = 3
                ";
                if ($conn->query($reset_users_sql) === false) {
                    die("Error resetting user data: " . $conn->error);
                }

                // Delete the current active event
                $delete_sql = "DELETE FROM voting_events WHERE id = ?";
                $delete_stmt = $conn->prepare($delete_sql);
                $delete_stmt->bind_param("i", $active_event['id']);

                if ($delete_stmt->execute()) {
                    $success_message = "Voting event deleted successfully! Backup files have been created.";
                    $active_event = null;
                    $can_add_new_event = true;
                } else {
                    $error_message = "Error deleting event: " . $delete_stmt->error;
                }
                $delete_stmt->close();

            } catch (Exception $e) {
                $error_message = "Error creating backup files: " . $e->getMessage();
            }
        }
    }
}

// Create ZIP archive of backup files if requested
if (isset($_GET['download_zip']) && isset($_SESSION['backup_files'])) {
    $zip = new ZipArchive();
    $zipName = 'backup_' . date('Y-m-d') . '.zip';
    $zipPath = $year_folder . '/' . $zipName;

    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
        foreach ($_SESSION['backup_files'] as $key => $file) {
            if ($key !== 'folder') {
                $filePath = $_SESSION['backup_files']['folder'] . '/' . $file;
                if (file_exists($filePath)) {
                    $zip->addFile($filePath, $file);
                }
            }
        }
        $zip->close();

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipName . '"');
        header('Content-Length: ' . filesize($zipPath));
        header('Pragma: no-cache');
        readfile($zipPath);
        unlink($zipPath);
        exit();
    }
}

// Handle winner image download
if (isset($_GET['download_winner_image']) && isset($_SESSION['winner']['backup_path'])) {
    $image_path = $_SESSION['winner']['backup_path'];
    if (file_exists($image_path)) {
        $image_extension = pathinfo($image_path, PATHINFO_EXTENSION);
        $filename = $_SESSION['winner']['backup_image'];
        
        header('Content-Type: image/' . $image_extension);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($image_path));
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        readfile($image_path);
        exit();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add Voting Event</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="css/add_voting.css">
</head>
<body>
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
        <a class="nav-link active" href="add_voting.php">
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
  <div class="main-content">
        <div class="form-container">
            <h3>Voting Event Management</h3>
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($success_message) ?>
                    <?php if (isset($_SESSION['backup_files'])): ?>
                                  <div class="mt-4 download-section p-3 bg-light rounded">
                <p class="font-weight-bold mb-3">Download backup files:</p>
                <div class="d-flex flex-column flex-md-row gap-3">
                    <a href="?download=vote_log" class="btn btn-info px-4 py-2 mb-2 mb-md-0 download-btn">
                        <i class="fas fa-download mr-2"></i>
                        Download Log Voting
                    </a>
                    <a href="?download=voting" class="btn btn-info px-4 py-2 download-btn">
                        <i class="fas fa-download mr-2"></i>
                        Download Data Voting
                    </a>
                </div>
              </div>
<?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($success_message) ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>

            <?php if ($active_event): ?>
    <div class="alert alert-info">
        <h4>Pemilihan yang sedang berlangsung</h4>
        <p><strong>Nama Pemilihan:</strong> <?= htmlspecialchars($active_event['event_name']) ?></p>
        <p><strong>Waktu Dimulai:</strong> <?= htmlspecialchars($active_event['start_date']) ?></p>
        <p><strong>Waktu Berakhir:</strong> <?= htmlspecialchars($active_event['end_date']) ?></p>
        <p><strong>Deskripsi:</strong> <?= htmlspecialchars($active_event['description']) ?></p>
    </div>
    <div class="d-flex justify-content-between mb-3">
        <a href="pilih_pemenang.php" class="btn btn-primary">Pilih Pemenang</a>
        <form action="<?= htmlspecialchars($_SERVER["PHP_SELF"]) ?>" method="post" onsubmit="return confirmDeletion()">
            <input type="hidden" name="action" value="delete">
            <button type="submit" class="btn btn-danger">Akhiri Pemilihan</button>
        </form>
    </div>
            <?php elseif ($can_add_new_event): ?>
                <form action="<?= htmlspecialchars($_SERVER["PHP_SELF"]) ?>" method="post">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group">
                        <label for="event_name">Event Name:</label>
                        <input type="text" class="form-control" id="event_name" name="event_name" required>
                    </div>

                    <div class="form-group">
                        <label for="start_date">Start Date:</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" required>
                    </div>

                    <div class="form-group">
                        <label for="end_date">End Date:</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" required>
                    </div>

                    <div class="form-group">
                        <label for="description">Description:</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Add Voting Event</button>
                </form>
            <?php else: ?>
                <div class="alert alert-warning">
                    <p>The most recent voting event has ended, but you cannot add a new event yet. Please wait until the current date is after the end date of the last event.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
   <!-- Winner Modal -->
   <div class="modal fade winner-modal" id="winnerModal" tabindex="-1" role="dialog" aria-labelledby="winnerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="winnerModalLabel">🎉 Winner Announcement 🎉</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body text-center">
                    <?php if (isset($_SESSION['winner'])): ?>
                        <div class="winner-image-container mb-3">
                            <?php if (isset($_SESSION['winner']['pic_url'])): ?>
                                <img src="<?= htmlspecialchars($_SESSION['winner']['pic_url']) ?>" 
                                     alt="Winner" 
                                     class="winner-image">
                            <?php endif; ?>
                        </div>
                        <h3 class="text-success mb-4"><?= htmlspecialchars($_SESSION['winner']['username']) ?></h3>
                        <div class="winner-details">
                            <p class="mb-2"><strong>Jabatan:</strong> <?= htmlspecialchars($_SESSION['winner']['jabatan']) ?></p>
                            <p class="mb-0"><strong>Skor:</strong> <?= htmlspecialchars($_SESSION['winner']['score']) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <?php if (isset($_SESSION['winner']['backup_image'])): ?>
                        <a href="?download_winner_image=1" class="btn btn-info">
                            <i class="fas fa-download mr-2"></i>Download Winner Image
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://unpkg.com/feather-icons"></script>
    <script>
    <?php if (isset($_SESSION['winner'])): ?>
        $(document).ready(function() {
            $('#winnerModal').modal('show');
        });
        <?php 
            // Clear the session winner data after showing the modal
            unset($_SESSION['winner']);
        endif; 
        ?>

    function confirmDeletion() {
    return confirm("Apakah Anda yakin ingin mengakhiri pemilihan? Jika belum memilih pemenang, kandidat dengan skor tertinggi akan otomatis menjadi pemenang.");
    }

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