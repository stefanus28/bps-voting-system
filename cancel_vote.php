<?php
// cancel_vote.php
session_start();

// Check if user is logged in
if (!isset($_SESSION['login']) || $_SESSION['login'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];
$candidate_id = isset($_POST['candidate_id']) ? (int)$_POST['candidate_id'] : 0;

if ($candidate_id === 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid candidate ID']);
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");

if ($conn->connect_error) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

// Begin transaction
$conn->begin_transaction();

try {
    // Get the vote log and score
    $stmt = $conn->prepare("SELECT score_given FROM vote_log WHERE user_id = ? AND choosen_id = ? AND voting_event_id = (SELECT id FROM voting_events WHERE start_date <= CURDATE() AND end_date >= CURDATE() LIMIT 1)");
    $stmt->bind_param("ii", $user_id, $candidate_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $vote = $result->fetch_assoc();
    
    if (!$vote) {
        throw new Exception('Vote not found');
    }
    
    $score_given = $vote['score_given'];
    
    // Delete the vote log
    $stmt = $conn->prepare("DELETE FROM vote_log WHERE user_id = ? AND choosen_id = ? AND voting_event_id = (SELECT id FROM voting_events WHERE start_date <= CURDATE() AND end_date >= CURDATE() LIMIT 1)");
    $stmt->bind_param("ii", $user_id, $candidate_id);
    $stmt->execute();
    
    // Update candidate's score
    $stmt = $conn->prepare("UPDATE user SET score = score - ? WHERE ID = ?");
    $stmt->bind_param("ii", $score_given, $candidate_id);
    $stmt->execute();
    
    // Update user's vote_left and vote_stat
    $stmt = $conn->prepare("UPDATE user SET vote_left = vote_left + 1, vote_stat = 0 WHERE ID = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    
    $conn->commit();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    $conn->rollback();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>