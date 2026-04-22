<?php
// reset_vote.php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vote_id'])) {
    $vote_id = intval($_POST['vote_id']);
    
    // Establish MySQLi connection
    $conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");
    
    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // First, get the vote details including the voter's ID
        $getVoteSQL = "SELECT choosen_id, score_given, user_id FROM vote_log WHERE id = ?";
        $stmt = $conn->prepare($getVoteSQL);
        $stmt->bind_param("i", $vote_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $voteData = $result->fetch_assoc();
        
        if ($voteData) {
            // Get the chosen user's current score
            $getUserSQL = "SELECT score FROM user WHERE ID = ?";
            $stmt = $conn->prepare($getUserSQL);
            $stmt->bind_param("i", $voteData['choosen_id']);
            $stmt->execute();
            $userResult = $stmt->get_result();
            $userData = $userResult->fetch_assoc();
            
            if ($userData) {
                // Calculate new score (ensure it doesn't go below 0)
                $newScore = max(0, ($userData['score'] ?? 0) - $voteData['score_given']);
                
                // Update user's score
                $updateUserSQL = "UPDATE user SET score = ? WHERE ID = ?";
                $stmt = $conn->prepare($updateUserSQL);
                $stmt->bind_param("ii", $newScore, $voteData['choosen_id']);
                $stmt->execute();
                
                // Increment vote_left for the voter
                $updateVoterSQL = "UPDATE user SET vote_left = vote_left + 1 WHERE ID = ?";
                $stmt = $conn->prepare($updateVoterSQL);
                $stmt->bind_param("i", $voteData['user_id']);
                $stmt->execute();
                
                // Delete the vote log
                $deleteVoteSQL = "DELETE FROM vote_log WHERE id = ?";
                $stmt = $conn->prepare($deleteVoteSQL);
                $stmt->bind_param("i", $vote_id);
                $stmt->execute();
                
                // Commit transaction
                $conn->commit();
                
                // Return success response with details
                echo json_encode([
                    'success' => true,
                    'message' => 'Vote reset successful',
                    'details' => [
                        'user_id' => $voteData['choosen_id'],
                        'voter_id' => $voteData['user_id'],
                        'score_reduced' => $voteData['score_given'],
                        'new_score' => $newScore
                    ]
                ]);
            } else {
                throw new Exception("User not found");
            }
        } else {
            throw new Exception("Vote not found");
        }
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
    
    $conn->close();
    exit();
}
?>