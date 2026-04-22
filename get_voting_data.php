<?php
// Database connection
$conn = mysqli_connect("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Get month from GET parameter
if (isset($_GET['month'])) {
    $month = mysqli_real_escape_string($conn, strtolower($_GET['month']));
    
    // Use provided year or default to current year
    $year = isset($_GET['year']) ? mysqli_real_escape_string($conn, $_GET['year']) : date("Y");
    
    $table_name = "voting_" . $month . "_" . $year;

    // Check if the table exists
    $check_table = mysqli_query($conn, "SHOW TABLES LIKE '$table_name'");
    if (mysqli_num_rows($check_table) == 0) {
        echo json_encode([]);
        exit;
    }

    // Query to get all employees' voting data for the specified month and year
    $query = "SELECT username, jabatan, score 
              FROM `$table_name` 
              WHERE score IS NOT NULL 
              ORDER BY score DESC";
              
    $result = mysqli_query($conn, $query);

    $voting_data = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $voting_data[] = $row;
        }
    }

    // Return the voting data as JSON
    header('Content-Type: application/json');
    echo json_encode($voting_data);
} else {
    echo json_encode([]);
}

// Close the database connection
mysqli_close($conn);
?>