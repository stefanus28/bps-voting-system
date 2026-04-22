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

$message = '';
$messageType = '';

// Handle profile picture approval
if (isset($_POST['approve_request'])) {
  $request_id = $_POST['request_id'];
  $user_id = $_POST['user_id'];
  $admin_id = $_SESSION['admin_id'];

  // Start transaction
  $conn->begin_transaction();

  try {
      // Get the request details
      $get_request = $conn->prepare("SELECT content, request_type, file_extension FROM request WHERE id = ?");
      if ($get_request === false) {
          throw new Exception("Prepare failed: " . $conn->error);
      }
      
      if (!$get_request->bind_param("i", $request_id)) {
          throw new Exception("Binding parameters failed: " . $get_request->error);
      }
      
      if (!$get_request->execute()) {
          throw new Exception("Execute failed: " . $get_request->error);
      }

      $request_result = $get_request->get_result();
      $request_data = $request_result->fetch_assoc();
      
      if ($request_data['request_type'] === 'profile_picture') {
          // Handle profile picture approval (existing code)
          $timestamp = time();
          $approved_filename = 'profile_' . $user_id . '_' . $timestamp . '.' . $request_data['file_extension'];
          
          $pending_path = __DIR__ . '/' . $request_data['content'];
          $approved_path = __DIR__ . '/uploads/' . $approved_filename;
          
          $uploads_dir = __DIR__ . '/uploads';
          if (!file_exists($uploads_dir)) {
              mkdir($uploads_dir, 0777, true);
          }

          if (!copy($pending_path, $approved_path)) {
              throw new Exception("Failed to copy profile picture file");
          }

          $pic_url = 'uploads/' . $approved_filename;
          $update_user = $conn->prepare("UPDATE user SET pic_url = ? WHERE ID = ?");
          $update_user->bind_param("si", $pic_url, $user_id);
          $update_user->execute();
      } 
      elseif ($request_data['request_type'] === 'quote') {
          // Update user's quote
          $update_quote = $conn->prepare("UPDATE user SET quote = ? WHERE ID = ?");
          if ($update_quote === false) {
              throw new Exception("Prepare failed for quote update: " . $conn->error);
          }
          
          if (!$update_quote->bind_param("si", $request_data['content'], $user_id)) {
              throw new Exception("Binding parameters failed for quote update");
          }
          
          if (!$update_quote->execute()) {
              throw new Exception("Failed to update user quote: " . $update_quote->error);
          }
          
          $update_quote->close();
      }

      // Update the request status
      $update_request = $conn->prepare("UPDATE request SET approved_by = ?, approval_timestamp = NOW() WHERE id = ?");
      $update_request->bind_param("ii", $admin_id, $request_id);
      $update_request->execute();

      $conn->commit();
      $message = ucfirst($request_data['request_type']) . " successfully approved";
      $messageType = "success";
  } catch (Exception $e) {
      $conn->rollback();
      $message = "Error: " . $e->getMessage();
      $messageType = "danger";
  }
}

// Handle disapproval
if (isset($_POST['disapprove_request'])) {
  $request_id = $_POST['request_id'];
  $user_id = $_POST['user_id'];

  try {
      // Get request type
      $get_type = $conn->prepare("SELECT request_type FROM request WHERE id = ?");
      $get_type->bind_param("i", $request_id);
      $get_type->execute();
      $type_result = $get_type->get_result();
      $request_type = $type_result->fetch_assoc()['request_type'];
      
      // If it's a quote request, remove the quote from user table if it was previously approved
      if ($request_type === 'quote') {
          $remove_quote = $conn->prepare("UPDATE user SET quote = NULL WHERE ID = ?");
          $remove_quote->bind_param("i", $user_id);
          $remove_quote->execute();
          $remove_quote->close();
      }
      
      // Update request status
      $update_request = $conn->prepare("UPDATE request SET approved_by = NULL, approval_timestamp = NULL WHERE id = ?");
      $update_request->bind_param("i", $request_id);
      $update_request->execute();

      $message = ucfirst($request_type) . " request disapproved successfully";
      $messageType = "warning";
      
      $get_type->close();
  } catch (Exception $e) {
      $message = "Error: " . $e->getMessage();
      $messageType = "danger";
  }
}

// Handle delete request
if (isset($_POST['delete_request'])) {
  $request_id = $_POST['request_id'];
  
  try {
      // Begin transaction
      $conn->begin_transaction();
      
      // Get request details before deletion
      $get_request = $conn->prepare("SELECT content, request_type, user_id FROM request WHERE id = ?");
      $get_request->bind_param("i", $request_id);
      $get_request->execute();
      $request_result = $get_request->get_result();
      $request_data = $request_result->fetch_assoc();

      // Delete the request from database
      $delete_stmt = $conn->prepare("DELETE FROM request WHERE id = ?");
      $delete_stmt->bind_param("i", $request_id);
      
      if ($delete_stmt->execute()) {
          // Handle profile picture deletion
          if ($request_data['request_type'] === 'profile_picture') {
              $file_path = __DIR__ . '/' . $request_data['content'];
              if (file_exists($file_path) && strpos($file_path, '/pending/') !== false) {
                  unlink($file_path);
              }
          }
          // Handle quote deletion
          elseif ($request_data['request_type'] === 'quote') {
              // Optionally remove the quote from user if it was an approved quote
              $update_quote = $conn->prepare("UPDATE user SET quote = NULL WHERE ID = ? AND quote = ?");
              $update_quote->bind_param("is", $request_data['user_id'], $request_data['content']);
              $update_quote->execute();
              $update_quote->close();
          }
          
          $message = ucfirst($request_data['request_type']) . " request deleted successfully";
          $messageType = "success";
          
          $conn->commit();
      } else {
          throw new Exception("Failed to delete request");
      }
      
      $get_request->close();
      $delete_stmt->close();
  } catch (Exception $e) {
      $conn->rollback();
      $message = "Error: " . $e->getMessage();
      $messageType = "danger";
  }
} 
// Fetch all requests with content
$sql = "SELECT r.*, u.username, u.jabatan, a.username as approver_name, r.approval_timestamp
        FROM request r 
        JOIN user u ON r.user_id = u.ID 
        LEFT JOIN admin a ON r.approved_by = a.ID 
        ORDER BY r.timestamp DESC";
$result = $conn->query($sql);

// Rest of the HTML remains the same, but update the modal content display:
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Management Dashboard</title>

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
      padding: 0.8rem 1rem;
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

    /* Color updates for the dashboard cards */
    .card {
      border: none;
      border-radius: 8px;
      transition: all 0.3s ease;
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
    }

    .card h2 {
      font-size: 2.2rem;
      margin-bottom: 5px;
    }

    .card p {
      margin: 0;
      font-size: 1.1rem;
    }

    /* Color gradients with improved contrast */
    .card.bg-primary {
      background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
    }

    .card.bg-info {
      background: linear-gradient(135deg, #0072ff 0%, #00c6ff 100%);
    }

    .card.bg-success {
      background: linear-gradient(135deg, #00b09b 0%, #96c93d 100%);
    }

    /* Table design improvements */
    table.table {
      width: 100%;
      border-collapse: collapse;
      table-layout: fixed;
    }

    table.table th, table.table td {
      padding: 12px 15px;
      text-align: center;
      vertical-align: middle;
      border-bottom: 1px solid #ddd;
    }

    table.table th {
      background-color: #f8f9fa;
      font-weight: bold;
      color: #343a40;
    }

    table.table td {
      color: #495057;
    }

    table.table-striped tbody tr:nth-of-type(odd) {
      background-color: #f2f2f2;
    }

    table.table-hover tbody tr:hover {
      background-color: #e9ecef;
      transition: background-color 0.3s ease;
    }

    /* Hover effects for dashboard elements */
    .dashboard-card {
      cursor: pointer;
      transition: all 0.2s ease;
    }

    .dashboard-card:hover {
      transform: scale(1.03);
      background-color: #e0e0e0;
    }

    /* Improvements to table responsiveness */
    .table-responsive {
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
    }

    .table th, .table td {
      white-space: nowrap;
    }

    /* Button styling improvements */
    .btn {
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .btn:hover {
      transform: translateY(-3px);
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }

    /* Small UI tweaks for a more modern look */
    h1, h3 {
      color: #343a40;
    }

    h3 {
      margin-top: 10px;
      font-weight: 300;
    }
    .request-table {
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
    margin: 20px 0;
  }

  .request-table thead th {
    background: #f8f9fa;
    border-bottom: 2px solid #dee2e6;
    color: #495057;
    font-weight: 600;
    padding: 15px;
    text-transform: uppercase;
    font-size: 0.85rem;
    letter-spacing: 0.5px;
  }

  .request-table tbody td {
    padding: 20px 15px;
    vertical-align: middle;
    border-bottom: 1px solid #eee;
  }

  .request-table tbody tr:last-child td {
    border-bottom: none;
  }

  .request-table tbody tr:hover {
    background-color: #f8f9fa;
    transition: background-color 0.2s ease;
  }

  /* Status badges */
  .status-badge {
    padding: 6px 12px;
    border-radius: 50px;
    font-size: 0.85rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  .status-badge.pending {
    background-color: #fff3cd;
    color: #856404;
    border: 1px solid #ffeeba;
  }

  .status-badge.approved {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
  }

  /* Action buttons */
  .action-btn {
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.85rem;
    font-weight: 500;
    transition: all 0.2s ease;
    margin: 0 2px;
  }

  .action-btn:hover {
    transform: translateY(-1px);
  }

  .action-btn i {
    width: 16px;
    height: 16px;
    margin-right: 4px;
  }

  /* View quote button */
  .view-quote-btn {
    background-color: #e3f2fd;
    color: #0d47a1;
    border: none;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.85rem;
    transition: all 0.2s ease;
  }

  .view-quote-btn:hover {
    background-color: #bbdefb;
  }

  /* Time badge */
  .time-badge {
    background-color: #f8f9fa;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
    color: #6c757d;
  }

  /* Modal improvements */
  .quote-modal .modal-content {
    border-radius: 10px;
    border: none;
  }

  .quote-modal .modal-header {
    background-color: #f8f9fa;
    border-radius: 10px 10px 0 0;
    padding: 15px 20px;
  }

  .quote-modal .modal-body {
    padding: 20px;
  }

  .quote-modal .modal-footer {
    border-top: 1px solid #eee;
    padding: 15px 20px;
  }

  .quote-card {
    background-color: #f8f9fa;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 15px;
  }

  .meta-info {
    font-size: 0.85rem;
    color: #6c757d;
    margin-bottom: 10px;
  }

  .quote-content {
    font-size: 1rem;
    line-height: 1.6;
    color: #343a40;
    margin-bottom: 15px;
    white-space: pre-wrap;
    word-break: break-word;
  }
  .content-preview {
        min-width: 200px;
    }

    .preview-container {
        width: 100px;
        height: 100px;
        overflow: hidden;
        border-radius: 8px;
        cursor: pointer;
        transition: transform 0.2s;
    }

    .preview-container:hover {
        transform: scale(1.05);
    }

    .preview-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 8px;
    }

    .quote-preview {
        max-width: 300px;
        font-size: 0.9rem;
        color: #495057;
        background: #f8f9fa;
        padding: 10px;
        border-radius: 8px;
        position: relative;
    }

    .quote-preview button {
        padding: 0;
        color: #007bff;
        text-decoration: underline;
        background: none;
        border: none;
        font-size: 0.8rem;
    }

    .approval-info {
        display: flex;
        flex-direction: column;
        font-size: 0.75rem;
        margin-top: 4px;
    }

    .modal-body img {
        max-height: 80vh;
        object-fit: contain;
    }

    .quote-preview-content {
        white-space: pre-wrap;
        font-size: 1rem;
        line-height: 1.6;
        color: #343a40;
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
    }

    .quote-preview-header {
        color: #495057;
        border-bottom: 1px solid #dee2e6;
        padding-bottom: 10px;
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
        <a class="nav-link" href="admin_changepass.php">
          <span data-feather="key"></span> Change Password
        </a>
      </li>
      <li class="nav-item">
              <a class="nav-link active" href="user_request.php">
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
                    <h1 class="h2">User Requests</h1>
                </div>

                <?php if (isset($message) && !empty($message)): ?>
                <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <?php endif; ?>
                <div class="table-responsive" style="overflow-x: auto;">
                <table class="table table-hover mb-0">
    <thead>
        <tr>
            <th>ID</th>
            <th>User Info</th>
            <th>Request Type</th>
            <th>Content Preview</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php while($row = $result->fetch_assoc()): ?>
        <tr>
            <td class="text-muted">#<?php echo htmlspecialchars($row['id']); ?></td>
            
            <td>
                <div class="d-flex flex-column">
                    <span class="font-weight-medium"><?php echo htmlspecialchars($row['username']); ?></span>
                    <small class="text-muted"><?php echo htmlspecialchars($row['jabatan']); ?></small>
                    <small class="text-muted">
                        <i data-feather="clock" class="mr-1"></i>
                        <?php echo date('d M Y H:i', strtotime($row['timestamp'])); ?>
                    </small>
                </div>
            </td>

            <td>
                <span class="badge badge-info">
                    <?php echo ucfirst(htmlspecialchars($row['request_type'])); ?>
                </span>
            </td>
            
            <td class="content-preview">
                <?php if($row['request_type'] === 'profile_picture'): ?>
                    <div class="preview-container">
                        <img src="<?php echo htmlspecialchars($row['content']); ?>" 
                             alt="Profile Picture" 
                             class="preview-image"
                             onclick="openImagePreview('<?php echo htmlspecialchars($row['content']); ?>')"
                             title="Click to enlarge">
                    </div>
                <?php else: ?>
                    <div class="quote-preview">
                        <?php 
                        $quote = htmlspecialchars($row['content']);
                        echo (strlen($quote) > 100) ? substr($quote, 0, 100) . '...' : $quote;
                        ?>
                        <button type="button" class="btn btn-link btn-sm" 
                                onclick="openQuotePreview('<?php echo addslashes($quote); ?>', '<?php echo htmlspecialchars($row['username']); ?>')">
                            Read More
                        </button>
                    </div>
                <?php endif; ?>
            </td>
            
            <td>
                <?php if($row['approved_by']): ?>
                    <span class="status-badge approved">
                        <i data-feather="check-circle" class="mr-1"></i> Approved
                        <div class="approval-info">
                            <small>by <?php echo htmlspecialchars($row['approver_name']); ?></small>
                            <small><?php echo date('d/m/Y H:i', strtotime($row['approval_timestamp'])); ?></small>
                        </div>
                    </span>
                <?php else: ?>
                    <span class="status-badge pending">
                        <i data-feather="clock" class="mr-1"></i> Pending
                    </span>
                <?php endif; ?>
            </td>
            
            <td>
                <div class="d-flex">
                    <?php if(!$row['approved_by']): ?>
                    <form method="POST" action="" class="mr-2">
                        <input type="hidden" name="request_id" value="<?php echo $row['id']; ?>">
                        <input type="hidden" name="user_id" value="<?php echo $row['user_id']; ?>">
                        <button type="submit" name="approve_request" class="action-btn btn btn-success btn-sm">
                            <i data-feather="check"></i> Approve
                        </button>
                    </form>
                    <?php else: ?>
                    <form method="POST" action="" class="mr-2">
                        <input type="hidden" name="request_id" value="<?php echo $row['id']; ?>">
                        <input type="hidden" name="user_id" value="<?php echo $row['user_id']; ?>">
                        <button type="submit" name="disapprove_request" class="action-btn btn btn-warning btn-sm">
                            <i data-feather="x"></i> Disapprove
                        </button>
                    </form>
                    <?php endif; ?>
                    <form method="POST" action="">
                        <input type="hidden" name="request_id" value="<?php echo $row['id']; ?>">
                        <button type="submit" name="delete_request" class="action-btn btn btn-danger btn-sm"
                                onclick="return confirm('Are you sure you want to delete this request?')">
                            <i data-feather="trash-2"></i> Delete
                        </button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

    </div>
</div>

            </main>
        </div>
    </div>
    <div class="modal fade" id="imagePreviewModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Profile Picture Preview</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body text-center">
                <img id="previewImage" src="" alt="Profile Picture" class="img-fluid">
            </div>
        </div>
    </div>
</div>

<!-- Quote Preview Modal -->
<div class="modal fade" id="quotePreviewModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Quote Preview</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="quote-preview-header mb-3">
                    <strong id="quoteUsername"></strong>
                </div>
                <div id="quoteContent" class="quote-preview-content"></div>
            </div>
        </div>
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

        function openImagePreview(imageSrc) {
    document.getElementById('previewImage').src = imageSrc;
    $('#imagePreviewModal').modal('show');
}

function openQuotePreview(quote, username) {
    document.getElementById('quoteUsername').textContent = username + "'s Quote";
    document.getElementById('quoteContent').textContent = quote;
    $('#quotePreviewModal').modal('show');
}
    </script>