<?php
// Database connection
$conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set the content type and headers for Excel download
header("Content-type: application/vnd-ms-excel");
$timestamp = date('Y-m-d_H-i-s');
header("Content-Disposition: attachment; filename=Log_Akun_User_$timestamp.xls");

?>
<table border="1">
  <thead>
    <tr>
      <th>ID</th>
      <th>Waktu</th>
      <th>Jenis Operasi</th>
      <th>Admin ID</th>
      <th>User ID</th>
    </tr>
  </thead>
  <tbody>
    <?php
    // Query to get log data with user information
    $log_query = "SELECT al.id, al.timestamp, al.operation_status, al.admin_id, al.user_id 
                  FROM account_log al 
                  ORDER BY al.timestamp DESC";
    
    // Execute query with error checking
    $log_result = $conn->query($log_query);
    
    if ($log_result === false) {
        die("Error in query: " . $conn->error);
    }

    if ($log_result->num_rows > 0) {
        while($log = $log_result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($log['id']) . "</td>";
            echo "<td>" . date('Y-m-d H:i:s', strtotime($log['timestamp'])) . "</td>";
            echo "<td>";
            // Add badge-like styling for operation status
            switch($log['operation_status']) {
                case 'CREATE':
                    echo '<span style="color: green;">';
                    break;
                case 'DELETE':
                    echo '<span style="color: red;">';
                    break;
                case 'UPDATE':
                    echo '<span style="color: blue;">';
                    break;
                case 'APPROVE':
                    echo '<span style="color: #17a2b8;">';
                    break;
                case 'DISAPPROVE':
                    echo '<span style="color: #ffc107;">';
                    break;
                case 'PASSWORD_CHANGE':
                    echo '<span style="color: purple;">';
                    break;
                default:
                    echo '<span>';
            }
            echo htmlspecialchars($log['operation_status']) . '</span>';
            echo "</td>";
            echo "<td>" . htmlspecialchars($log['admin_id'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($log['user_id']) . "</td>";
            echo "</tr>";
        }
    } else {
        echo "<tr><td colspan='5'>No records found</td></tr>";
    }
    ?>
  </tbody>
</table>
<?php
$conn->close();
?>