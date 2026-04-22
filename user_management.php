<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if admin is logged in
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: index.php");
    exit();
}

// Get the admin username and ID from the session
$admin_username = isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'Admin';
$admin_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : 0;

// Database connection
$conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");
function hashPassword($password) {
  $options = [
    'memory_cost' => 1024 * 128, // 128MB memory cost
    'time_cost' => 6,             // 6 iterations
    'threads' => 2                // 2 threads (can increase if you have more CPU cores)
];
  return password_hash($password, PASSWORD_ARGON2ID, $options);
}
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
function getPasswordLength($password) {
  // For Argon2id hashed passwords, return a reasonable fixed length 
  // since the actual hash length doesn't correspond to original password length
  return 8; // Show 8 asterisks for all passwords for security
}

// Function to log account operations
function logAccountOperation($admin_id, $user_id, $operation) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO account_log (operation_status, admin_id, user_id, timestamp) VALUES (?, ?, ?, NOW())");
    if (!$stmt) {
        echo "Prepare failed: (" . $conn->errno . ") " . $conn->error;
        return;
    }
    $stmt->bind_param("sii", $operation, $admin_id, $user_id);
    $result = $stmt->execute();
    if (!$result) {
        echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
    } else {
        echo "Log entry added successfully for operation: " . $operation;
    }
    $stmt->close();
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $user_id = $_POST['user_id'];

        echo "Received action: " . $action . " for user ID: " . $user_id . "<br>";

        switch ($action) {
          case 'create':
            $new_username = $_POST['new_username'];
            $jabatan = $_POST['jabatan'];
            $new_password = hashPassword($_POST['new_password']); // Hash password securely
            $status = 'inactive'; // Set default status to inactive
        
            // Handle file upload
            $target_dir = "uploads/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0755, true);
            }
            
            // Generate unique filename using timestamp and random string
            $timestamp = time();
            $random_string = bin2hex(random_bytes(8));
            $file_extension = strtolower(pathinfo($_FILES["profile_pic"]["name"], PATHINFO_EXTENSION));
            $target_file = $target_dir . $timestamp . "_" . $random_string . "." . $file_extension;
            
            $uploadOk = 1;
            $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
            // Perform comprehensive file validation
            try {
                // Check if image file is actual image
                $check = getimagesize($_FILES["profile_pic"]["tmp_name"]);
                if($check === false) {
                    throw new Exception("File is not an image.");
                }
        
                // Check file size (5MB limit)
                if ($_FILES["profile_pic"]["size"] > 5000000) {
                    throw new Exception("Sorry, your file is too large. Maximum size is 5MB.");
                }
        
                // Allow certain file formats
                if(!in_array($imageFileType, ["jpg", "jpeg", "png", "gif"])) {
                    throw new Exception("Sorry, only JPG, JPEG, PNG & GIF files are allowed.");
                }
        
                // Validate MIME type
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime_type = finfo_file($finfo, $_FILES["profile_pic"]["tmp_name"]);
                finfo_close($finfo);
                
                $allowed_mime_types = ['image/jpeg', 'image/png', 'image/gif'];
                if (!in_array($mime_type, $allowed_mime_types)) {
                    throw new Exception("Invalid file type detected.");
                }
        
                // If everything is ok, try to upload file
                if (!move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_file)) {
                    throw new Exception("Sorry, there was an error uploading your file.");
                }
        
                // Start transaction
                $conn->begin_transaction();
        
                try {
                    // Check if username already exists
                    $check_stmt = $conn->prepare("SELECT ID FROM user WHERE username = ?");
                    $check_stmt->bind_param("s", $new_username);
                    $check_stmt->execute();
                    $result = $check_stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        throw new Exception("Username already exists. Please choose a different username.");
                    }
                    $check_stmt->close();
        
                    // Insert new user into database
                    $stmt = $conn->prepare("INSERT INTO user (username, password, created_by, status, pic_url, jabatan) VALUES (?, ?, ?, ?, ?, ?)");
                    if (!$stmt) {
                        throw new Exception("Database prepare failed: " . $conn->error);
                    }
        
                    $stmt->bind_param("ssisss", $new_username, $new_password, $admin_id, $status, $target_file, $jabatan);
                    
                    if (!$stmt->execute()) {
                        throw new Exception("Failed to create user: " . $stmt->error);
                    }
        
                    $new_user_id = $stmt->insert_id;
                    $stmt->close();
        
                    // Log the account creation
                    logAccountOperation($admin_id, $new_user_id, "CREATE");
        
                    // Commit transaction
                    $conn->commit();
        
                    echo json_encode([
                        'status' => 'success',
                        'message' => 'User created successfully',
                        'user_id' => $new_user_id
                    ]);
        
                } catch (Exception $e) {
                    // Rollback transaction on error
                    $conn->rollback();
                    
                    // Delete uploaded file if it exists
                    if (file_exists($target_file)) {
                        unlink($target_file);
                    }
                    
                    throw new Exception("Database error: " . $e->getMessage());
                }
        
            } catch (Exception $e) {
                // Delete uploaded file if it exists
                if (isset($target_file) && file_exists($target_file)) {
                    unlink($target_file);
                }
                
                echo json_encode([
                    'status' => 'error',
                    'message' => $e->getMessage()
                ]);
            }
            break;

            case 'edit':
              $new_username = $_POST['new_username'];
              $new_jabatan = $_POST['new_jabatan'];
              $new_quote = $_POST['new_quote'];
              
              // Start building the query
              if (!empty($_POST['new_password'])) {
                  $new_password = hashPassword($_POST['new_password']);
                  $stmt = $conn->prepare("UPDATE user SET username = ?, password = ?, jabatan = ?, quote = ? WHERE ID = ?");
                  $stmt->bind_param("ssssi", $new_username, $new_password, $new_jabatan, $new_quote, $user_id);
              } else {
                  $stmt = $conn->prepare("UPDATE user SET username = ?, jabatan = ?, quote = ? WHERE ID = ?");
                  $stmt->bind_param("sssi", $new_username, $new_jabatan, $new_quote, $user_id);
              }
              
              if (!$stmt) {
                  echo "Prepare failed: (" . $conn->errno . ") " . $conn->error;
                  break;
              }
              
              $result = $stmt->execute();
              if (!$result) {
                  echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
              } else {
                  echo "User updated successfully";
                  logAccountOperation($admin_id, $user_id, "UPDATE");
              }
              $stmt->close();
              break;
          


                case 'disapprove_all':
                  $conn->begin_transaction();
                  try {
                      // Get all active users
                      $get_active = $conn->prepare("SELECT ID FROM user WHERE status = 'active'");
                      $get_active->execute();
                      $active_users = $get_active->get_result();
                      
                      // Update all active users to inactive
                      $update_stmt = $conn->prepare("UPDATE user SET status = 'inactive' WHERE status = 'active'");
                      if (!$update_stmt) {
                          throw new Exception("Prepare failed: (" . $conn->errno . ") " . $conn->error);
                      }
                      
                      $result = $update_stmt->execute();
                      if (!$result) {
                          throw new Exception("Execute failed: (" . $update_stmt->errno . ") " . $update_stmt->error);
                      }
                      
                      // Log each disapproval
                      while ($user = $active_users->fetch_assoc()) {
                          logAccountOperation($admin_id, $user['ID'], "DISAPPROVE");
                      }
                      
                      $conn->commit();
                      echo "All users have been disapproved successfully";
                      
                  } catch (Exception $e) {
                      $conn->rollback();
                      echo "Error: " . $e->getMessage();
                  }
                  break;
              case 'delete':
                // Start transaction
                $conn->begin_transaction();
            
                try {
                    // Delete from vote_log where user is either the voter or the chosen one
                    $delete_votes_stmt = $conn->prepare("DELETE FROM vote_log WHERE user_id = ? OR choosen_id = ?");
                    if (!$delete_votes_stmt) {
                        throw new Exception("Prepare failed for vote deletion: (" . $conn->errno . ") " . $conn->error);
                    }
                    $delete_votes_stmt->bind_param("ii", $user_id, $user_id);
                    $delete_votes_result = $delete_votes_stmt->execute();
                    if (!$delete_votes_result) {
                        throw new Exception("Execute failed for vote deletion: (" . $delete_votes_stmt->errno . ") " . $delete_votes_stmt->error);
                    }
                    $delete_votes_stmt->close();
            
                    // Log the deletion
                    $log_stmt = $conn->prepare("INSERT INTO account_log (operation_status, admin_id, user_id, timestamp) VALUES (?, ?, ?, NOW())");
                    if (!$log_stmt) {
                        throw new Exception("Prepare failed for logging: (" . $conn->errno . ") " . $conn->error);
                    }
                    $operation = "DELETE";
                    $log_stmt->bind_param("sii", $operation, $admin_id, $user_id);
                    $log_result = $log_stmt->execute();
                    if (!$log_result) {
                        throw new Exception("Execute failed for logging: (" . $log_stmt->errno . ") " . $log_stmt->error);
                    }
                    $log_stmt->close();
            
                    // Delete the user
                    $delete_stmt = $conn->prepare("DELETE FROM user WHERE ID = ?");
                    if (!$delete_stmt) {
                        throw new Exception("Prepare failed for user deletion: (" . $conn->errno . ") " . $conn->error);
                    }
                    $delete_stmt->bind_param("i", $user_id);
                    $delete_result = $delete_stmt->execute();
                    if (!$delete_result) {
                        throw new Exception("Execute failed for user deletion: (" . $delete_stmt->errno . ") " . $delete_stmt->error);
                    }
                    $delete_stmt->close();
            
                    // If we've gotten this far, commit the transaction
                    $conn->commit();
                    echo "User and all related voting records deleted successfully and action logged.";
                } catch (Exception $e) {
                    // An error occurred; rollback the transaction
                    $conn->rollback();
                    echo "Error: " . $e->getMessage();
                }
                break;
                case 'approve_all':
                  $conn->begin_transaction();
                  try {
                      // Get all inactive users
                      $get_inactive = $conn->prepare("SELECT ID FROM user WHERE status = 'inactive'");
                      $get_inactive->execute();
                      $inactive_users = $get_inactive->get_result();
                      
                      // Update all inactive users to active
                      $update_stmt = $conn->prepare("UPDATE user SET status = 'active' WHERE status = 'inactive'");
                      if (!$update_stmt) {
                          throw new Exception("Prepare failed: (" . $conn->errno . ") " . $conn->error);
                      }
                      
                      $result = $update_stmt->execute();
                      if (!$result) {
                          throw new Exception("Execute failed: (" . $update_stmt->errno . ") " . $update_stmt->error);
                      }
                      
                      // Log each approval
                      while ($user = $inactive_users->fetch_assoc()) {
                          logAccountOperation($admin_id, $user['ID'], "APPROVE");
                      }
                      
                      $conn->commit();
                      echo "All users have been approved successfully";
                      
                  } catch (Exception $e) {
                      $conn->rollback();
                      echo "Error: " . $e->getMessage();
                  }
                  break;
                  case 'toggle_visibility':
                    $stmt = $conn->prepare("SELECT visibility FROM user WHERE ID = ?");
                    if (!$stmt) {
                        echo "Prepare failed: (" . $conn->errno . ") " . $conn->error;
                        break;
                    }
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $user = $result->fetch_assoc();
                    $stmt->close();
                
                    $new_visibility = ($user['visibility'] == 'visible') ? 'invisible' : 'visible';
                    $operation = ($new_visibility == 'visible') ? 'UNHIDE' : 'HIDE';
                
                    $stmt = $conn->prepare("UPDATE user SET visibility = ? WHERE ID = ?");
                    if (!$stmt) {
                        echo "Prepare failed: (" . $conn->errno . ") " . $conn->error;
                        break;
                    }
                    $stmt->bind_param("si", $new_visibility, $user_id);
                    $result = $stmt->execute();
                    if (!$result) {
                        echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                    } else {
                        echo "User visibility updated successfully";
                        logAccountOperation($admin_id, $user_id, $operation);
                    }
                    $stmt->close();
                    break;
                
                  case 'approve':
                    case 'disapprove':
                        $stmt = $conn->prepare("SELECT status FROM user WHERE ID = ?");
                        if (!$stmt) {
                            echo "Prepare failed: (" . $conn->errno . ") " . $conn->error;
                            break;
                        }
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $user = $result->fetch_assoc();
                        $stmt->close();
                    
                        $new_status = ($action == 'approve') ? 'active' : 'inactive';
                        $operation = ($action == 'approve') ? 'APPROVE' : 'DISAPPROVE';
                    
                        $stmt = $conn->prepare("UPDATE user SET status = ? WHERE ID = ?");
                        if (!$stmt) {
                            echo "Prepare failed: (" . $conn->errno . ") " . $conn->error;
                            break;
                        }
                        $stmt->bind_param("si", $new_status, $user_id);
                        $result = $stmt->execute();
                        if (!$result) {
                            echo "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
                        } else {
                            echo "User status updated successfully";
                            logAccountOperation($admin_id, $user_id, $operation);
                        }
                        $stmt->close();
                        break;
  }
        
        // Don't redirect immediately, allow time to see debug output
        echo "<br>Action completed. <a href='" . $_SERVER['PHP_SELF'] . "'>Return to user management</a>";
        exit();
    }
}
$log_query = "
    SELECT 
        al.operation_status,
        al.timestamp,
        u.username as affected_user,
        a.username as admin_username
    FROM account_log al
    LEFT JOIN user u ON al.user_id = u.ID
    LEFT JOIN admin a ON al.admin_id = a.ID
    ORDER BY al.timestamp DESC";

$log_result = $conn->query($log_query);
if (!$log_result) {
    echo "Log query failed: (" . $conn->errno . ") " . $conn->error;
}

// Fetch users from the database
$result = $conn->query("SELECT * FROM user");
if (!$result) {
    echo "Query failed: (" . $conn->errno . ") " . $conn->error;
}

// Rest of the HTML remains the same...
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Management</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f5f6fa;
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

    .sidebar-heading {
      padding: 1.2rem;
      color: #fff;
      font-size: 1.2rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 1px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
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

    .nav-link {
      color: #555;
    }

    .nav-link.active {
      color: #28a745;
      font-weight: bold;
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

    .card {
      border: none;
      border-radius: 8px;
    }

    .table-responsive {
      background: #ffffff;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    /* Green and white table theme */
    table {
      background-color: #fff;
      width: 100%;
      margin-bottom: 1rem;
      border-collapse: collapse;
    }

    thead {
      background-color: #049DD9;
      color: white;
    }

    thead th {
      text-align: center;
      padding: 10px;
    }

    tbody tr {
      border-bottom: 1px solid #ddd;
    }

    tbody tr:hover {
      background-color: #e8f5e9;
    }

    tbody td {
      padding: 12px;
      text-align: center;
      vertical-align: middle;
    }

    .profile-icon {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      margin-right: 10px;
      object-fit: cover;
    }

    .btn-primary, .btn-danger, .btn-secondary, .btn-success {
      border-radius: 5px;
      padding: 6px 12px;
    }

    .search-bar {
      margin-bottom: 20px;
    }

    @media (max-width: 768px) {
      .table-responsive {
        padding: 10px;
      }

      tbody td {
        padding: 8px;
      }

      .search-bar input {
        width: 100%;
      }

      .sidebar {
        height: auto;
      }
      /* Table Container Styles */
.table-responsive {
  background: #ffffff;
  padding: 24px;
  border-radius: 12px;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
  margin: 20px 0;
}

/* Table Styles */
.table {
  width: 100%;
  margin-bottom: 0;
  border: none;
  border-collapse: separate;
  border-spacing: 0;
}

/* Header Styles */
.table thead th {
  background-color: #28a745;
  color: white;
  font-weight: 600;
  padding: 16px;
  text-align: left;
  border: none;
  white-space: nowrap;
}

.table thead th:first-child {
  border-top-left-radius: 8px;
}

.table thead th:last-child {
  border-top-right-radius: 8px;
}

/* Body Styles */
.table tbody tr {
  transition: all 0.2s ease;
}

.table tbody tr:hover {
  background-color: #f8f9fa;
}

.table tbody td {
  padding: 16px;
  vertical-align: middle;
  border-bottom: 1px solid #e9ecef;
}

/* Profile Column Styles */
.profile-column {
  display: flex;
  align-items: center;
  gap: 12px;
}

.profile-icon {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid #e9ecef;
}

/* Action Buttons Container */
.action-buttons {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  justify-content: flex-start;
}

/* Button Styles */
.btn {
  padding: 6px 12px;
  border-radius: 6px;
  font-size: 0.875rem;
  font-weight: 500;
  transition: all 0.2s ease;
  min-width: 80px;
}

.btn-sm {
  padding: 4px 10px;
  font-size: 0.8125rem;
}

/* Specific Button Styles */
.btn-primary {
  background-color: #0d6efd;
  border-color: #0d6efd;
}

.btn-danger {
  background-color: #dc3545;
  border-color: #dc3545;
}

.btn-success {
  background-color: #03A678;
  border-color: #28a745;
}

.btn-warning {
  background-color: #ffc107;
  border-color: #ffc107;
  color: #000;
}

.btn-secondary {
  background-color: #6c757d;
  border-color: #6c757d;
}

.btn-info {
  background-color: #0dcaf0;
  border-color: #0dcaf0;
}

/* Hover Effects */
.btn:hover {
  filter: brightness(90%);
  transform: translateY(-1px);
}

/* Responsive Adjustments */
@media (max-width: 768px) {
  .table-responsive {
    padding: 16px;
  }
  
  .action-buttons {
    flex-direction: column;
    gap: 4px;
  }
  
  .btn {
    width: 100%;
  }
  
  .table td {
    padding: 12px;
  }
}
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background-color: #f8f9fa;
    color: #333;
  }

  /* Sidebar Styles */
  .sidebar {
    background-color: #ffffff;
    border-right: 1px solid #ddd;
    min-height: 100vh;
    padding: 10px;
    transition: all 0.3s;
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

  .nav-link {
    color: #555;
    font-size: 1rem;
    padding: 10px;
  }

  .nav-link:hover {
    background-color: #f0f0f0;
    border-radius: 4px;
  }

  .nav-link.active {
    background: rgba(255, 255, 255, 0.2);
      color: #fff !important;
      font-weight: 600;
  }

  /* Responsive Sidebar */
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


  /* Table Styles */
  .table-responsive {
    background: #ffffff;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
  }

  table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 1rem;
  }

  thead {
    background-color: #049DD9;
    color: #049DD9;
  }

  thead th {
    padding: 12px;
    text-align: center;
  }

  tbody tr {
    border-bottom: 1px solid #ddd;
  }

  tbody tr:hover {
    background-color: #f1f8e9;
  }

  tbody td {
    padding: 12px;
    text-align: center;
    vertical-align: middle;
  }

  /* Button Styles */
  .btn {
    border-radius: 5px;
    padding: 6px 12px;
    margin: 2px;
    font-size: 0.9rem;
  }

  .btn-primary {
    background-color: #007bff;
    color: #ffffff;
  }

  .btn-danger {
    background-color: #dc3545;
    color: #ffffff;
  }

  .btn-secondary {
    background-color: #6c757d;
    color: #ffffff;
  }

  .btn-success {
    background-color: #28a745;
    color: #ffffff;
  }

  /* Search Bar */
  .search-bar {
    margin-bottom: 20px;
  }

  .search-bar input {
    width: 100%;
    padding: 10px;
    border-radius: 4px;
    border: 1px solid #ddd;
  }

  /* Improved Profile Icon */
  .profile-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    margin-right: 8px;
  }
  }
  /* Responsive Adjustments */
  @media (max-width: 768px) {
    .table-responsive {
      padding: 10px;
    }

    tbody td {
      padding: 8px;
      font-size: 0.85rem;
    }

    .search-bar input {
      width: 100%;
    }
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
        <a class="nav-link active" href="user_management.php">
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
          <h1 class="h2">User Management</h1>
          <h3>Welcome, <?php echo htmlspecialchars($admin_username); ?></h3>
        </div>

        <!-- Tab Navigation -->
        <ul class="nav nav-tabs mb-4" id="managementTabs" role="tablist">
          <li class="nav-item">
            <a class="nav-link active" id="users-tab" data-toggle="tab" href="#users" role="tab" aria-controls="users" aria-selected="true">
              User Management
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" id="logs-tab" data-toggle="tab" href="#logs" role="tab" aria-controls="logs" aria-selected="false">
              Log Akun User
            </a>
          </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content" id="managementTabsContent">
          <!-- Users Tab -->
          <div class="tab-pane fade show active" id="users" role="tabpanel" aria-labelledby="users-tab">
            <!-- Create User Button -->
            <div class="mb-3">
            <button class="btn btn-success" data-toggle="modal" data-target="#createUserModal">Create User</button>
            <button class="btn btn-primary" onclick="confirmApproveAll()">Approve All Users</button>
            <button class="btn btn-danger" onclick="confirmDisapproveAll()">Disapprove All Users</button>
            </div>
            <!-- Search Bar -->
            <div class="search-bar">
              <input type="text" id="searchInput" class="form-control" placeholder="Search users by username..." onkeyup="searchTable()">
            </div>

            <!-- User Table -->
            <div class="table-responsive">
              <table class="table table-hover table-bordered" id="userTable">
                <thead>
                  <tr>
                    <th scope="col">Profile</th>
                    <th scope="col">Username</th>
                    <th scope="col">Password</th>
                    <th scope="col">Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                      <td>
                        <img src="<?php echo htmlspecialchars($row['pic_url'] ?: 'https://via.placeholder.com/40'); ?>" alt="Profile Icon" class="profile-icon">
                        <a href="ganti_fotoadm.php?user_id=<?php echo $row['ID']; ?>" class="btn btn-secondary btn-sm">Change</a>
                      </td>
                      <td><?php echo htmlspecialchars($row['username']); ?></td>
                      <td><?php echo str_repeat('*', getPasswordLength($row['password'])); ?></td>
                      <td>
                      <button class="btn btn-primary btn-sm" onclick="openEditModal(<?php echo $row['ID']; ?>, '<?php echo $row['username']; ?>')">Edit</button>
                      <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?php echo $row['ID']; ?>)">Delete</button>
                      <button class="btn <?php echo $row['status'] == 'active' ? 'btn-warning' : 'btn-success'; ?> btn-sm approve-btn" 
                          onclick="toggleApproval(<?php echo $row['ID']; ?>, '<?php echo $row['status']; ?>', this)">
                          <?php echo $row['status'] == 'active' ? 'Disapprove' : 'Approve'; ?>
                      </button>
                      <button class="btn <?php echo $row['visibility'] == 'visible' ? 'btn-secondary' : 'btn-info'; ?> btn-sm visibility-btn" 
                          onclick="toggleVisibility(<?php echo $row['ID']; ?>, '<?php echo $row['visibility']; ?>', this)">
                          <?php echo $row['visibility'] == 'visible' ? 'Hide' : 'Unhide'; ?>
                      </button>
                    </td>
                    </tr>
                  <?php endwhile; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Logs Tab -->
          <div class="tab-pane fade" id="logs" role="tabpanel" aria-labelledby="logs-tab">
            <div class="d-flex justify-content-end mb-3">
              <a href="export_logs.php" class="btn btn-success">
                <i class="fas fa-file-excel"></i> Export to Excel
              </a>
          </div>

              <table class="table table-hover table-bordered">
                <thead>
                  <tr>
                    <th scope="col">Waktu</th>
                    <th scope="col">Jenis Operasi</th>
                    <th scope="col">User yang terkena</th>
                    <th scope="col">Dilakukan oleh</th>
                  </tr>
                </thead>
                <tbody>
                  <?php while($log = $log_result->fetch_assoc()): ?>
                    <tr>
                      <td><?php echo date('Y-m-d H:i:s', strtotime($log['timestamp'])); ?></td>
                      <td>
                        <span class="badge <?php 
                          switch($log['operation_status']) {
                            case 'CREATE':
                              echo 'badge-success';
                              break;
                            case 'DELETE':
                              echo 'badge-danger';
                              break;
                            case 'UPDATE':
                              echo 'badge-primary';
                              break;
                            case 'APPROVE':
                              echo 'badge-info';
                              break;
                            case 'DISAPPROVE':
                              echo 'badge-warning';
                              break;
                            default:
                              echo 'badge-secondary';
                          }
                        ?>">
                          <?php echo htmlspecialchars($log['operation_status']); ?>
                        </span>
                      </td>
                      <td><?php echo htmlspecialchars($log['affected_user'] ?? 'Deleted User'); ?></td>
                      <td><?php echo htmlspecialchars($log['admin_username']); ?></td>
                    </tr>
                  <?php endwhile; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </main>
                              <!-- Account Log Table -->
      

  <div class="modal fade" id="approveAllModal" tabindex="-1" role="dialog" aria-labelledby="approveAllModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="approveAllModalLabel">Confirm Approve All</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Apkah anda yakin ingin mengizinkan semua kandidat?</p>
                <p>Hal ini akan Membuat semua kandidat menjadi aktif</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="approveAll()">Approve All</button>
            </div>
        </div>
    </div>
</div>

  <!-- Add new modal for Disapprove All confirmation -->
<div class="modal fade" id="disapproveAllModal" tabindex="-1" role="dialog" aria-labelledby="disapproveAllModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="disapproveAllModalLabel">Confirm Disapprove All</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Apakah anda yakin ingin menonaktifkan semua kandidat?</p>
                <p>Hal ini akan membuat semua kandidat menjadi tidak aktif</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="disapproveAll()">Disapprove All</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel">Edit User</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editForm" method="POST">
                <div class="modal-body">
                    <input type="hidden" id="edit_user_id" name="user_id">
                    <div class="form-group">
                        <label for="new_username">Username</label>
                        <input type="text" class="form-control" id="new_username" name="new_username" required>
                    </div>
                    <div class="form-group">
                        <label for="new_password">New Password (Optional)</label>
                        <input type="password" class="form-control" id="new_password" name="new_password">
                        <small class="form-text text-muted">Leave blank to keep current password</small>
                    </div>
                    <div class="form-group">
                        <label for="new_quote">Kata Mutiara</label>
                        <textarea class="form-control" id="new_quote" name="new_quote" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="new_jabatan">Jabatan</label>
                        <select class="form-control" id="new_jabatan" name="new_jabatan" required>
                            <option value="">Select Jabatan</option>
                            <option value="Statistisi Terampil">Statistisi Terampil</option>
                            <option value="Statistisi Mahir">Statistisi Mahir</option>
                            <option value="Statistisi Penyelia">Statistisi Penyelia</option>
                            <option value="Statistisi Ahli Pertama">Statistisi Ahli Pertama</option>
                            <option value="Statistisi Ahli Muda">Statistisi Ahli Muda</option>
                            <option value="Statistisi Ahli Madya">Statistisi Ahli Madya</option>
                            <option value="Pranata Komputer Ahli Muda">Pranata Komputer Ahli Muda</option>
                            <option value="Pranata Keuangan APBN Mahir">Pranata Keuangan APBN Mahir</option>
                            <option value="Analis Pengelolaan Keuangan APBN Ahli Pertama">Analis Pengelolaan Keuangan APBN Ahli Pertama</option>
                            <option value="Fungsional Umum/Staf Umum">Fungsional Umum/Staf Umum</option>
                            <option value="Jabatan Struktural">Jabatan Struktural</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" name="edit">Save changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

    <div class="modal fade" id="createUserModal" tabindex="-1" role="dialog" aria-labelledby="createUserModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="createUserModalLabel">Create New User</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form id="createUserForm" method="POST" enctype="multipart/form-data">
        <div class="modal-body">
          <input type="hidden" name="action" value="create">
          <div class="form-group">
            <label for="new_username">Username</label>
            <input type="text" class="form-control" id="new_username" name="new_username" required>
          </div>
          <div class="form-group">
            <label for="new_password">Password</label>
            <input type="password" class="form-control" id="new_password" name="new_password" required>
          </div>
          <div class="form-group">
            <label for="jabatan">Jabatan</label>
            <select class="form-control" id="jabatan" name="jabatan" required>
              <option value="">Select Jabatan</option>
              <option value="Statistisi Terampil">Statistisi Terampil</option>
              <option value="Statistisi Mahir">Statistisi Mahir</option>
              <option value="Statistisi Penyelia">Statistisi Penyelia</option>
              <option value="Statistisi Ahli Pertama">Statistisi Ahli Pertama</option>
              <option value="Statistisi Ahli Muda">Statistisi Ahli Muda</option>
              <option value="Statistisi Ahli Madya">Statistisi Ahli Madya</option>
              <option value="Pranata Komputer Ahli Muda">Pranata Komputer Ahli Muda</option>
              <option value="Pranata Keuangan APBN Mahir">Pranata Keuangan APBN Mahir</option>
              <option value="Analis Pengelolaan Keuangan APBN Ahli Pertama">Analis Pengelolaan Keuangan APBN Ahli Pertama</option>
              <option value="Fungsional Umum/Staf Umum">Fungsional Umum/Staf Umum</option>
              <option value="Jabatan Struktural">Jabatan Struktural</option>
            </select>
          </div>
          <div class="form-group">
          <label for="profile_pic">Profile Picture</label>
          <input type="file" class="form-control-file" id="profile_pic" name="profile_pic" accept="image/*" required onchange="previewImage(this);">
          <div id="imagePreview" class="mt-3" style="display: none;">
            <img id="preview" src="#" alt="Preview" style="max-width: 200px; max-height: 200px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
          </div>
      </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary">Create User</button>
        </div>
      </form>
    </div>
  </div>
</div>

  <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
  <script src="https://unpkg.com/feather-icons"></script>
  <script>
    feather.replace();
    function previewImage(input) {
    const preview = document.getElementById('preview');
    const previewDiv = document.getElementById('imagePreview');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.src = e.target.result;
            previewDiv.style.display = 'block';
        }
        
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.src = '#';
        previewDiv.style.display = 'none';
    }
}                          
    function openEditModal(userId, username) {
        document.getElementById('edit_user_id').value = userId;
        document.getElementById('new_username').value = username;
        document.getElementById('new_password').value = ''; // Clear password field
        $('#editModal').modal('show');
    }
    function confirmApproveAll() {
    $('#approveAllModal').modal('show');
}
function confirmDisapproveAll() {
    $('#disapproveAllModal').modal('show');
}

function disapproveAll() {
    $('#disapproveAllModal').modal('hide');
    submitForm('disapprove_all', '');
}
function approveAll() {
    $('#approveAllModal').modal('hide');
    submitForm('approve_all', '');
}
    function confirmDelete(userId) {
    // Create and show a Bootstrap modal for confirmation
    const modalHtml = `
        <div class="modal fade" id="deleteConfirmModal" tabindex="-1" role="dialog" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteConfirmModalLabel">Konfirmasi Penghapusan</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p>Apakah anda yakin menghapus user ini?</p>
                        <p class="text-danger">Hal ini akan menghapus voting yang dilakukan user terkait</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-danger" onclick="proceedWithDelete(${userId})">Hapus</button>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Remove existing modal if any
    const existingModal = document.getElementById('deleteConfirmModal');
    if (existingModal) {
        existingModal.remove();
    }

    // Add the modal to the document
    document.body.insertAdjacentHTML('beforeend', modalHtml);

    // Show the modal
    $('#deleteConfirmModal').modal('show');
}
function toggleVisibility(userId, currentVisibility, button) {
    var action = 'toggle_visibility';
    if (confirm('Are you sure you want to ' + (currentVisibility === 'visible' ? 'hide' : 'unhide') + ' this user?')) {
        submitForm(action, userId);
        
        // Update button text and class
        if (currentVisibility === 'visible') {
            button.textContent = 'Unhide';
            button.classList.remove('btn-secondary');
            button.classList.add('btn-info');
        } else {
            button.textContent = 'Hide';
            button.classList.remove('btn-info');
            button.classList.add('btn-secondary');
        }
    }
}
function proceedWithDelete(userId) {
    $('#deleteConfirmModal').modal('hide');
    submitForm('delete', userId);
}

    function toggleApproval(userId, currentStatus, button) {
    var action = currentStatus === 'active' ? 'disapprove' : 'approve';
    if (confirm('Are you sure you want to ' + action + ' this user?')) {
        submitForm(action, userId);
        
        // Update button text and class
        if (action === 'approve') {
            button.textContent = 'Disapprove';
            button.classList.remove('btn-success');
            button.classList.add('btn-warning');
        } else {
            button.textContent = 'Approve';
            button.classList.remove('btn-warning');
            button.classList.add('btn-success');
        }
    }
}

    function submitForm(action, userId) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input name="action" value="' + action + '"><input name="user_id" value="' + userId + '">';
        document.body.append(form);
        form.submit();
    }

    // Modify the edit form submission
    document.getElementById('editForm').onsubmit = function(e) {
        e.preventDefault();
        var userId = document.getElementById('edit_user_id').value;
        var newUsername = document.getElementById('new_username').value;
        var newPassword = document.getElementById('new_password').value;
        var newJabatan = document.getElementById('new_jabatan').value;
        var newQuote = document.getElementById('new_quote').value;
        
        var form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input name="action" value="edit">' +
                        '<input name="user_id" value="' + userId + '">' +
                        '<input name="new_username" value="' + newUsername + '">' +
                        '<input name="new_password" value="' + newPassword + '">' +
                        '<input name="new_jabatan" value="' + newJabatan + '">' +
                        '<input name="new_quote" value="' + newQuote + '">';
        document.body.append(form);
        form.submit();
    };
   

    // Search Function
    function searchTable() {
        var input, filter, table, tr, td, i, txtValue;
        input = document.getElementById("searchInput");
        filter = input.value.toUpperCase();
        table = document.getElementById("userTable");
        tr = table.getElementsByTagName("tr");

        for (i = 1; i < tr.length; i++) {
            td = tr[i].getElementsByTagName("td")[1];
            if (td) {
                txtValue = td.textContent || td.innerText;
                tr[i].style.display = txtValue.toUpperCase().indexOf(filter) > -1 ? "" : "none";
            }
        }
        
    }
    function toggleSidebar() {
  const sidebar = document.getElementById('sidebar');
  sidebar.classList.toggle('active');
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
