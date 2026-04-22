<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
session_start();

// Function to send JSON response
function sendJsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

// Log incoming request details
error_log("Check vote status request - Session: " . print_r($_SESSION, true) . ", GET: " . print_r($_GET, true));

// Check if user is logged in
if (!isset($_SESSION['login']) || $_SESSION['login'] != 1) {
    error_log("User not logged in - Session status: " . print_r($_SESSION, true));
    sendJsonResponse(['error' => 'Not logged in'], 401);
}

// Validate user_id exists in session
if (!isset($_SESSION['user_id'])) {
    error_log("No user_id in session");
    sendJsonResponse(['error' => 'Invalid session data'], 400);
}

// Validate candidate_id parameter
if (!isset($_GET['candidate_id'])) {
    error_log("No candidate_id provided in request");
    sendJsonResponse(['error' => 'Missing candidate ID'], 400);
}

// Validate candidate_id is numeric
if (!is_numeric($_GET['candidate_id'])) {
    error_log("Invalid candidate_id format: " . $_GET['candidate_id']);
    sendJsonResponse(['error' => 'Invalid candidate ID format'], 400);
}

$user_id = $_SESSION['user_id'];
$candidate_id = (int)$_GET['candidate_id'];

// Database connection with error handling
try {
    $conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");
    
    if ($conn->connect_error) {
        error_log("Database connection failed: " . $conn->connect_error);
        sendJsonResponse(['error' => 'Database connection failed'], 500);
    }
    
    // Get current voting event
    $stmt = $conn->prepare("SELECT id FROM voting_events WHERE start_date <= CURDATE() AND end_date >= CURDATE() LIMIT 1");
    
    if (!$stmt) {
        error_log("Failed to prepare voting event query: " . $conn->error);
        sendJsonResponse(['error' => 'Database query preparation failed'], 500);
    }
    
    if (!$stmt->execute()) {
        error_log("Failed to execute voting event query: " . $stmt->error);
        sendJsonResponse(['error' => 'Database query execution failed'], 500);
    }
    
    $result = $stmt->get_result();
    $voting_event = $result->fetch_assoc();
    
    if (!$voting_event) {
        error_log("No active voting event found");
        sendJsonResponse(['error' => 'No active voting event'], 404);
    }
    
    $voting_event_id = $voting_event['id'];
    
    // Check if user has voted for this candidate
    $vote_check_sql = "SELECT COUNT(*) as vote_count FROM vote_log 
                      WHERE user_id = ? AND choosen_id = ? AND voting_event_id = ?";
    
    $stmt = $conn->prepare($vote_check_sql);
    
    if (!$stmt) {
        error_log("Failed to prepare vote check query: " . $conn->error);
        sendJsonResponse(['error' => 'Vote check query preparation failed'], 500);
    }
    
    if (!$stmt->bind_param("iii", $user_id, $candidate_id, $voting_event_id)) {
        error_log("Failed to bind parameters: " . $stmt->error);
        sendJsonResponse(['error' => 'Parameter binding failed'], 500);
    }
    
    if (!$stmt->execute()) {
        error_log("Failed to execute vote check query: " . $stmt->error);
        sendJsonResponse(['error' => 'Vote check query execution failed'], 500);
    }
    
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    // Log the result
    error_log("Vote check result for user_id: $user_id, candidate_id: $candidate_id - Count: " . $row['vote_count']);
    
    // Send success response
    sendJsonResponse([
        'voted' => $row['vote_count'] > 0,
        'user_id' => $user_id,
        'candidate_id' => $candidate_id,
        'voting_event_id' => $voting_event_id
    ]);

} catch (Exception $e) {
    error_log("Unexpected error in check_voted_status: " . $e->getMessage());
    sendJsonResponse(['error' => 'An unexpected error occurred'], 500);
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    if (isset($conn)) {
        $conn->close();
    }
}
?>