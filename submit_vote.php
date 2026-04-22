<?php
session_start();

// Ensure user is logged in
if (!isset($_SESSION['login']) || $_SESSION['login'] != 1) {
    header("Location: index.php");
    exit();
}

// Get the user data from the session
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
if ($user_id == 0) {
    die("Invalid user.");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $candidate_id = isset($_POST['candidateId']) ? (int)$_POST['candidateId'] : 0;
    $total_score = 0;

    // Score map based on radio inputs
    $score_map = [
        'TS' => 1, // Tidak Setuju
        'KS' => 2, // Kurang Setuju
        'S'  => 3, // Setuju
        'SS' => 4  // Sangat Setuju
    ];

    // Calculate total score
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'question') !== false && isset($score_map[$value])) {
            $total_score += $score_map[$value];
        }
    }

    // Connect to the database
    $conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Check if user has already voted for this candidate
    $stmt = $conn->prepare("SELECT COUNT(*) as vote_count FROM vote_log WHERE user_id = ? AND choosen_id = ? AND voting_event_id = (SELECT id FROM voting_events WHERE start_date <= CURDATE() AND end_date >= CURDATE() LIMIT 1)");
    if (!$stmt) {
        die("Error preparing statement: " . $conn->error);
    }
    $stmt->bind_param("ii", $user_id, $candidate_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    if ($row['vote_count'] > 0) {
        header("Location: already_voted_candidate.php");
        exit();
    }

    // Check remaining votes
    $stmt = $conn->prepare("SELECT vote_left FROM user WHERE ID = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_data = $result->fetch_assoc();
    
    if ($user_data['vote_left'] <= 0) {
        header("Location: already_voted.php");
        exit();
    }

    $current_date = date('Y-m-d');

    // Fetch active voting event ID
    $stmt = $conn->prepare("SELECT id FROM voting_events WHERE start_date <= ? AND end_date >= ? LIMIT 1");
    if (!$stmt) {
        die("Error preparing statement: " . $conn->error);
    }
    $stmt->bind_param("ss", $current_date, $current_date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        die("No active voting event found.");
    }
    
    $voting_event = $result->fetch_assoc();
    $voting_event_id = $voting_event['id'];

    // Begin transaction
    $conn->begin_transaction();

    try {
        // Insert vote log
        $count_stat = 0;
        $stmt = $conn->prepare("INSERT INTO vote_log (user_id, choosen_id, score_given, timestamp, count_stat, voting_event_id) VALUES (?, ?, ?, NOW(), ?, ?)");
        $stmt->bind_param("iiiii", $user_id, $candidate_id, $total_score, $count_stat, $voting_event_id);
        $stmt->execute();

        // Update votes left and vote_stat if necessary
        $new_votes_left = $user_data['vote_left'] - 1;
        $vote_stat = ($new_votes_left == 0) ? 1 : 0;
        
        $stmt = $conn->prepare("UPDATE user SET vote_left = ?, vote_stat = ?, vote_date = NOW() WHERE ID = ?");
        $stmt->bind_param("iii", $new_votes_left, $vote_stat, $user_id);
        $stmt->execute();

        // Update candidate score
        $stmt = $conn->prepare("UPDATE user SET score = score + ? WHERE ID = ?");
        $stmt->bind_param("ii", $total_score, $candidate_id);
        $stmt->execute();

        // Mark vote as counted
        $stmt = $conn->prepare("UPDATE vote_log SET count_stat = 1 WHERE user_id = ? AND choosen_id = ? AND voting_event_id = ?");
        $stmt->bind_param("iii", $user_id, $candidate_id, $voting_event_id);
        $stmt->execute();

        // Commit transaction
        $conn->commit();

        // Redirect based on remaining votes
        if ($new_votes_left == 0) {
            header("Location: thank_you.php");
        } else {
            header("Location: polling_page.php");
        }
        exit();

    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        die("Error processing vote: " . $e->getMessage());
    }

    $conn->close();
}
?>